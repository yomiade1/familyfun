<?php

namespace App\Support;

use App\Models\GameNight;
use App\Models\Home;
use App\Models\LiveGame;
use App\Models\Pack;
use App\Models\Person;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Game nights across time zones (Milestone 7): turning what the creator
 * typed in their own time zone into one instant, showing that instant in
 * every home, the next night, the reminder banner, and the lobby its host
 * opened.
 */
class GameNights
{
    /** Local hours counted as late for a home: from 10 pm (22:00) up to 7 am. */
    public const LATE_FROM = 22;

    public const LATE_UNTIL = 7;

    /** The reminder banner shows from this many minutes before the start. */
    public const BANNER_MINUTES = 60;

    public function __construct(private Settings $settings) {}

    /**
     * The instant (UTC) that a date and a time mean in this time zone, or
     * null when they are not a real date and time. A time skipped by a
     * daylight-saving change moves forward, as clocks do.
     */
    public function instant(string $date, string $time, string $tz): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || ! preg_match('/^\d{2}:\d{2}$/', $time) || ! Settings::isTimezone($tz)) {
            return null;
        }
        [$y, $m, $d] = array_map('intval', explode('-', $date));
        [$h, $i] = array_map('intval', explode(':', $time));
        if (! checkdate($m, $d, $y) || $h > 23 || $i > 59) {
            return null;
        }

        return Carbon::create($y, $m, $d, $h, $i, 0, $tz)->utc();
    }

    /** @return Collection<int, Home> */
    public function homes(): Collection
    {
        return Home::query()->active()->ordered()->get();
    }

    /**
     * The instant as each home sees it: its name, city, local day and time,
     * and whether it is late there (10 pm to 7 am).
     *
     * @return list<array{home: string, city: string, tz: string, when: string, late: bool}>
     */
    public function inHomes(Carbon $instant, ?Collection $homes = null): array
    {
        return ($homes ?? $this->homes())->map(function (Home $home) use ($instant) {
            $local = $instant->copy()->setTimezone($home->timezone);

            return [
                'home' => $home->name,
                'city' => $home->city,
                'tz' => $home->timezone,
                'when' => $this->format($local, 'day_time'),
                'late' => $this->isLate($local),
            ];
        })->values()->all();
    }

    public function isLate(Carbon $local): bool
    {
        return $local->hour >= self::LATE_FROM || $local->hour < self::LATE_UNTIL;
    }

    /** A date or time in the shape named in lang/en/nights.php ("format"). */
    public function format(Carbon $local, string $shape): string
    {
        return $local->locale(app()->getLocale())->isoFormat(__("nights.format.$shape"));
    }

    /**
     * Every night that is on now or still to come, with the start of that
     * occurrence, soonest first.
     *
     * @return Collection<int, array{night: GameNight, start: Carbon}>
     */
    public function upcoming(?Carbon $now = null): Collection
    {
        $now ??= Carbon::now();

        return GameNight::query()->with(['pack', 'creator'])->get()
            ->map(fn (GameNight $night) => ['night' => $night, 'start' => $night->occurrence($now)])
            ->filter(fn (array $row) => $row['start'] !== null)
            ->sortBy(fn (array $row) => $row['start']->getTimestamp())
            ->values();
    }

    /** @return array{night: GameNight, start: Carbon}|null */
    public function next(?Carbon $now = null): ?array
    {
        return $this->upcoming($now)->first();
    }

    /**
     * The reminder banner for this person: a night they asked to be reminded
     * of (or are hosting) that starts within the hour or is on now.
     *
     * @return array{night: GameNight, start: Carbon, started: bool, lobby: LiveGame|null, host: bool}|null
     */
    public function banner(Person $person, ?Carbon $now = null): ?array
    {
        $now ??= Carbon::now();
        $ids = GameNight::query()
            ->where(fn ($q) => $q->where('created_by', $person->id)
                ->orWhereHas('reminded', fn ($r) => $r->where('people.id', $person->id)))
            ->pluck('id');
        if ($ids->isEmpty()) {
            return null;
        }

        $row = $this->upcoming($now)
            ->filter(fn (array $r) => $ids->contains($r['night']->id))
            ->first(fn (array $r) => $r['start']->copy()->subMinutes(self::BANNER_MINUTES)->lte($now));
        if (! $row) {
            return null;
        }
        $started = $row['start']->lte($now);

        return $row + [
            'started' => $started,
            'lobby' => $started ? $this->lobby($row['night'], $row['start']) : null,
            'host' => $row['night']->isHostableBy($person),
        ];
    }

    /** The game its host opened for this occurrence, while it is still open. */
    public function lobby(GameNight $night, Carbon $start): ?LiveGame
    {
        return LiveGame::query()->open()
            ->where('game_night_id', $night->id)
            ->where('created_at', '>=', $start->copy()->subMinutes(self::BANNER_MINUTES))
            ->latest('id')->first();
    }

    /** Has this person asked to be reminded of this night? */
    public function isReminded(GameNight $night, Person $person): bool
    {
        return $night->reminded()->where('people.id', $person->id)->exists();
    }

    /**
     * The packs a host can choose for a game night: published, unflagged and
     * with questions.
     *
     * @return Collection<int, Pack>
     */
    public function packChoices(): Collection
    {
        return Pack::query()->published()->has('questions')->orderBy('shelf')->orderBy('title')->get(['id', 'title', 'shelf', 'cover']);
    }

    /** The calendar file (RFC 5545) for a night: one event, weekly when it repeats, with a reminder an hour before. */
    public function calendar(GameNight $night, string $url, ?Carbon $now = null): string
    {
        $now ??= Carbon::now();
        $start = $night->isWeekly() ? $night->starts_at : ($night->occurrence($now) ?? $night->starts_at);
        $utc = fn (Carbon $c) => $c->copy()->utc()->format('Ymd\THis\Z');
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Family Fun//Game nights//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];
        $event = [
            'BEGIN:VEVENT',
            'UID:game-night-'.$night->id.'@'.(parse_url($url, PHP_URL_HOST) ?: 'family-fun'),
            'DTSTAMP:'.$utc($now),
        ];
        if ($night->isWeekly()) {
            // A weekly night repeats at its wall-clock time in its own zone.
            $lines = [...$lines, ...$this->vtimezone($night->timezone, $start)];
            $event[] = 'DTSTART;TZID='.$night->timezone.':'.$start->copy()->setTimezone($night->timezone)->format('Ymd\THis');
            $event[] = 'RRULE:FREQ=WEEKLY';
        } else {
            $event[] = 'DTSTART:'.$utc($start);
        }
        $event = [...$event,
            'DURATION:PT1H',
            'SUMMARY:'.$this->icsText($night->title),
            'DESCRIPTION:'.$this->icsText(__('nights.calendar.description', ['family' => $this->settings->familyName(), 'url' => $url])),
            'URL:'.$url,
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.$this->icsText($night->title),
            'TRIGGER:-PT1H',
            'END:VALARM',
            'END:VEVENT',
        ];
        $lines = [...$lines, ...$event, 'END:VCALENDAR'];

        return implode("\r\n", array_map(fn (string $l) => $this->fold($l), $lines))."\r\n";
    }

    /**
     * A VTIMEZONE for the zone, built from its real transitions from a year
     * before the first start to five years after, so calendars place every
     * repeat at the right instant.
     *
     * @return list<string>
     */
    private function vtimezone(string $tz, Carbon $start): array
    {
        $zone = new \DateTimeZone($tz);
        $from = $start->copy()->subYear()->getTimestamp();
        $to = $start->copy()->addYears(5)->getTimestamp();
        $transitions = $zone->getTransitions($from, $to) ?: [];
        $offset = fn (int $s) => sprintf('%s%02d%02d', $s < 0 ? '-' : '+', intdiv(abs($s), 3600), intdiv(abs($s) % 3600, 60));

        $out = ['BEGIN:VTIMEZONE', 'TZID:'.$tz];
        $previous = $transitions[0]['offset'] ?? 0;
        foreach ($transitions as $i => $t) {
            $kind = $t['isdst'] ? 'DAYLIGHT' : 'STANDARD';
            // The first entry is the state at $from, not a change; it is kept
            // as a starting rule so the zone is never empty.
            $local = (new \DateTimeImmutable('@'.$t['ts']))->setTimezone(new \DateTimeZone('UTC'))->modify(($previous >= 0 ? '+' : '-').abs($previous).' seconds');
            $out = [...$out,
                'BEGIN:'.$kind,
                'DTSTART:'.$local->format('Ymd\THis'),
                'TZOFFSETFROM:'.$offset($i === 0 ? $t['offset'] : $previous),
                'TZOFFSETTO:'.$offset($t['offset']),
                'TZNAME:'.$this->icsText($t['abbr']),
                'END:'.$kind,
            ];
            $previous = $t['offset'];
        }
        $out[] = 'END:VTIMEZONE';

        return $out;
    }

    /** Text escaped for a calendar file. */
    private function icsText(string $text): string
    {
        return str_replace(["\\", "\r\n", "\n", ',', ';'], ['\\\\', '\\n', '\\n', '\\,', '\\;'], $text);
    }

    /** Lines longer than 75 bytes are folded, without splitting a character. */
    private function fold(string $line): string
    {
        $out = '';
        $width = 75; // continuation lines start with a space
        while (strlen($line) > $width) {
            $cut = $width;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;
            }
            $out .= substr($line, 0, $cut)."\r\n ";
            $line = substr($line, $cut);
            $width = 74;
        }

        return $out.$line;
    }
}
