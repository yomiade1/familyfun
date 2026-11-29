<?php

namespace App\Support;

use App\Models\Home;
use App\Models\Note;
use App\Models\Person;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * The Village (Milestone 9): who is there, where they stand, knocks and notes.
 *
 * The server passes everything on; browsers only listen on the socket.
 *
 * - Being there: the Village page says it is there every ten seconds with
 *   the socket, every three without (POST /village/here). Someone heard
 *   from in the last 25 seconds is "in the Village". Arriving and leaving go
 *   out on the `presence-village` channel as `here` and `gone`.
 * - Moving: a step is the point the person is walking to, in the picture's
 *   own units (0 to 1000 each way). Steps are passed on as `move` at most
 *   four a second per person: a step that comes sooner is dropped (the next
 *   one carries the newer point).
 * - Knocking waves to everyone who lives in that home and is in the Village
 *   (`wave`, also kept for a minute for those who poll), and leaves a marker
 *   (a `knock` note) for those who are not.
 * - Notes: an adult's own words (up to 280 characters) or, for children, one
 *   of the steward's ready-made phrases.
 */
class Village
{
    public const CHANNEL = 'presence-village';

    public const PRESENT_MS = 25_000;

    public const STEP_MS = 250;     // four steps a second

    public const SIZE = 1000;       // the picture's units, each way

    public const NOTE_MAX = 280;

    public static function nowMs(): int
    {
        return (int) now()->getTimestampMs();
    }

    // ---- Ready-made phrases -------------------------------------------------

    /** The phrases children choose from, by key. @return array<string, string> */
    public function phrases(): array
    {
        $stored = app(Settings::class)->get('village_phrases');
        if (is_array($stored)) {
            return collect($stored)
                ->filter(fn ($p) => is_array($p) && filled($p['key'] ?? null) && filled($p['text'] ?? null))
                ->mapWithKeys(fn ($p) => [(string) $p['key'] => (string) $p['text']])->all();
        }

        return __('village.phrases.defaults');
    }

    /** The phrases as the steward screen edits them. @return list<array{key: string, text: string}> */
    public function phraseList(): array
    {
        return collect($this->phrases())->map(fn ($text, $key) => ['key' => (string) $key, 'text' => $text])->values()->all();
    }

    /** @param  list<array{key?: string|null, text?: string|null}>  $list */
    public function savePhrases(array $list): void
    {
        $clean = collect($list)
            ->map(fn ($p) => ['key' => filled($p['key'] ?? null) ? (string) $p['key'] : Str::lower(Str::random(8)), 'text' => trim((string) ($p['text'] ?? ''))])
            ->filter(fn ($p) => $p['text'] !== '')
            ->unique('key')->values()->all();
        app(Settings::class)->set(['village_phrases' => $clean]);
    }

    // ---- Who is there -------------------------------------------------------

    /** Everyone in the Village now: [id, x, y]. x and y are null until they have stood somewhere. @return Collection<int, array{0: int, 1: int|null, 2: int|null}> */
    public function present(): Collection
    {
        return DB::table('people')->where('active', true)
            ->where('village_seen_ms', '>=', self::nowMs() - self::PRESENT_MS)
            ->orderBy('id')->get(['id', 'village_x', 'village_y'])
            ->map(fn ($p) => [(int) $p->id, $p->village_x === null ? null : (int) $p->village_x, $p->village_y === null ? null : (int) $p->village_y]);
    }

    /** @return list<int> */
    public function presentIds(): array
    {
        return $this->present()->map(fn ($p) => $p[0])->all();
    }

    /** This person is on the Village page (and, when given, stands here). */
    public function here(Person $me, ?int $x = null, ?int $y = null): void
    {
        $now = self::nowMs();
        $was = DB::table('people')->where('id', $me->id)->value('village_seen_ms');
        $values = ['village_seen_ms' => $now];
        if ($x !== null && $y !== null) {
            $values += ['village_x' => $x, 'village_y' => $y];
        }
        DB::table('people')->where('id', $me->id)->update($values);
        if ($was === null || (int) $was < $now - self::PRESENT_MS) {
            $pos = DB::table('people')->where('id', $me->id)->first(['village_x', 'village_y']);
            $this->send('here', ['i' => $me->id, 'x' => $pos->village_x, 'y' => $pos->village_y]);
        }
    }

    /** A step: passed on unless the last was under a quarter of a second ago. True when passed on. */
    public function move(Person $me, int $x, int $y): bool
    {
        $now = self::nowMs();
        // One update decides, so two quick requests cannot both get through.
        $done = DB::table('people')->where('id', $me->id)
            ->where(fn ($q) => $q->whereNull('village_moved_ms')->orWhere('village_moved_ms', '<=', $now - self::STEP_MS))
            ->update(['village_x' => $x, 'village_y' => $y, 'village_moved_ms' => $now, 'village_seen_ms' => $now]);
        if ($done) {
            $this->send('move', ['i' => $me->id, 'x' => $x, 'y' => $y]);
        }

        return $done > 0;
    }

    public function leave(Person $me): void
    {
        DB::table('people')->where('id', $me->id)->update(['village_seen_ms' => null]);
        $this->send('gone', ['i' => $me->id]);
    }

    // ---- Knocking -----------------------------------------------------------

    /**
     * Knocks at a home: a wave to those there who are in the Village, and a
     * marker for the rest.
     *
     * @return array{residents: int, waved: list<string>, marker: bool}
     */
    public function knock(Person $me, Home $home): array
    {
        $residents = Person::query()->active()->where('home_id', $home->id)->whereKeyNot($me->id)->orderBy('name')->get();
        $here = $this->presentIds();
        $online = $residents->filter(fn (Person $p) => in_array($p->id, $here, true));
        $away = $residents->count() - $online->count();

        if ($online->isNotEmpty()) {
            $n = $this->nextWave();
            $wave = ['n' => $n, 'f' => $me->id, 'h' => $home->id, 't' => $online->pluck('id')->values()->all()];
            foreach ($online as $p) {
                $key = "village.waves.{$p->id}";
                $list = collect(Cache::get($key, []))->filter(fn ($w) => $w['at'] >= self::nowMs() - 60_000)->take(-9)->values()->all();
                $list[] = $wave + ['at' => self::nowMs()];
                Cache::put($key, $list, now()->addMinutes(2));
            }
            $this->send('wave', $wave);
        }

        $marker = false;
        if ($away > 0) {
            // One marker per knocker until it is read: knocking again freshens it.
            $note = Note::query()->where('home_id', $home->id)->where('from_id', $me->id)
                ->where('kind', Note::KNOCK)->whereNull('read_at')->first();
            if ($note) {
                $note->touch();
            } else {
                Note::query()->create(['from_id' => $me->id, 'home_id' => $home->id, 'kind' => Note::KNOCK]);
            }
            $marker = true;
        }

        return ['residents' => $residents->count(), 'waved' => $online->pluck('name')->values()->all(), 'marker' => $marker];
    }

    /** Waves to this person after the one numbered $after, for those who poll. @return list<array{n: int, f: int, h: int}> */
    public function wavesFor(Person $me, int $after): array
    {
        return collect(Cache::get("village.waves.{$me->id}", []))
            ->filter(fn ($w) => $w['n'] > $after && $w['at'] >= self::nowMs() - 60_000)
            ->map(fn ($w) => ['n' => $w['n'], 'f' => $w['f'], 'h' => $w['h']])->values()->all();
    }

    private function nextWave(): int
    {
        Cache::add('village.wave.seq', 0, now()->addDays(30));

        return (int) Cache::increment('village.wave.seq');
    }

    // ---- Notes --------------------------------------------------------------

    /** Unread notes and knocks at this person's home. */
    public function unread(Person $me): int
    {
        if (! $me->home_id || ! $me->home?->active) {
            return 0;
        }

        return Note::query()->where('home_id', $me->home_id)->unread()->count();
    }

    // ---- Sending ------------------------------------------------------------

    /** @param array<string, mixed> $payload */
    private function send(string $event, array $payload): void
    {
        try {
            $broadcaster = Broadcast::connection();
            if ($broadcaster instanceof PusherBroadcaster) {
                $broadcaster->getPusher()->trigger([self::CHANNEL], $event, $payload);
            } else {
                $broadcaster->broadcast([self::CHANNEL], $event, $payload);
            }
        } catch (Throwable $e) {
            // Those who cannot be reached by the socket ask instead.
            Log::debug('Village message not sent: '.$e->getMessage());
        }
    }
}
