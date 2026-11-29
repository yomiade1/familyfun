<?php

namespace App\Support;

use App\Models\Game;
use App\Models\Home;
use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Person;
use App\Models\Score;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The family league: league points for finished games, seasons of three
 * months, players and houses.
 *
 * - A live quiz played to the end gives every player who answered at least
 *   one question 20 points plus one for every 40 of their quiz score (the
 *   prototype's podium: "earned N league points for the … house").
 * - A classic game reported finished gives 20 points, at most once every
 *   five minutes for the same game and person.
 * - Seasons are the calendar quarters in the family's time zone: January to
 *   March, April to June, July to September, October to December.
 * - Houses are the homes, ranked by the average of their people's points,
 *   so a small home can win. Points follow the person.
 *
 * Scores and badges are kept while a steward has the league hidden; only
 * the screens change.
 */
class League
{
    public const LIVE_BASE = 20;

    public const LIVE_DIVISOR = 40;

    public const CLASSIC_POINTS = 20;

    /** A classic game reported again within this many minutes is not counted again. */
    public const CLASSIC_GAP_MINUTES = 5;

    public function __construct(private Settings $settings, private Badges $badges) {}

    /** False when a steward has hidden the league. */
    public function shown(): bool
    {
        return $this->settings->leagueShown();
    }

    /** League points for a live quiz score. */
    public static function livePoints(int $quizScore): int
    {
        return self::LIVE_BASE + (int) round(max(0, $quizScore) / self::LIVE_DIVISOR);
    }

    // ---- Seasons --------------------------------------------------------------

    /**
     * The season holding this moment (now by default).
     *
     * @return array{key: string, start: Carbon, end: Carbon, label: string}
     */
    public function seasonAt(?Carbon $at = null): array
    {
        $local = ($at ?? now())->copy()->setTimezone($this->settings->timezone());

        return $this->seasonOf($local->year, intdiv($local->month - 1, 3) + 1);
    }

    /**
     * A season by its key, such as "2026-4"; null when there is no such
     * season or it has not begun.
     *
     * @return array{key: string, start: Carbon, end: Carbon, label: string}|null
     */
    public function season(string $key): ?array
    {
        if (preg_match('/^(20\d\d)-([1-4])$/', $key, $m) !== 1) {
            return null;
        }
        $season = $this->seasonOf((int) $m[1], (int) $m[2]);

        return $season['start']->lte(now()) ? $season : null;
    }

    /**
     * The current season and every season before it back to the first
     * score, newest first.
     *
     * @return list<array{key: string, start: Carbon, end: Carbon, label: string}>
     */
    public function seasons(): array
    {
        $season = $this->seasonAt();
        $first = Score::query()->min('played_at');
        $from = $first ? $this->seasonAt(Carbon::parse($first))['start'] : $season['start'];
        $list = [$season];
        while ($season['start']->gt($from) && count($list) < 400) {
            $season = $this->seasonAt($season['start']->copy()->subSecond());
            $list[] = $season;
        }

        return $list;
    }

    /** @return array{key: string, start: Carbon, end: Carbon, label: string} */
    private function seasonOf(int $year, int $quarter): array
    {
        $tz = $this->settings->timezone();
        $start = Carbon::create($year, ($quarter - 1) * 3 + 1, 1, 0, 0, 0, $tz);
        $end = $start->copy()->addMonthsNoOverflow(3);
        $last = $end->copy()->subDay();

        return [
            'key' => "{$year}-{$quarter}",
            'start' => $start->copy()->utc(),
            'end' => $end->copy()->utc(),
            'label' => __('league.season.label', [
                'from' => $start->locale(app()->getLocale())->isoFormat('MMMM'),
                'to' => $last->locale(app()->getLocale())->isoFormat('MMMM'),
                'year' => $year,
            ]),
        ];
    }

    // ---- Recording ------------------------------------------------------------

    /**
     * Writes the scores of a live game that was played to the end: one for
     * each player who answered at least one question. A game is never
     * counted twice. Then checks the badges.
     *
     * @return Collection<int, Score>
     */
    public function recordLive(LiveGame $game): Collection
    {
        $at = $game->finished_at ?? now();
        $scores = LivePlayer::query()->with('person')->where('live_game_id', $game->id)->whereHas('answers')->get()
            ->filter(fn (LivePlayer $p) => $p->person?->active)
            ->map(fn (LivePlayer $p) => Score::query()->firstOrCreate(
                ['live_game_id' => $game->id, 'person_id' => $p->person_id],
                ['source' => Score::LIVE, 'pack_id' => $game->pack_id, 'points' => self::livePoints($p->score), 'quiz_score' => $p->score, 'played_at' => $at],
            ))->values();

        $this->badges->afterLiveGame($game, $scores);

        return $scores;
    }

    /**
     * A classic game finished by this person (reported by the game page's
     * shared script). Counted when the person may play the game, and not
     * again for the same game within five minutes. Null when not counted.
     */
    /** Scores finished offline are accepted this long afterwards. */
    public const OFFLINE_DAYS = 7;

    public function recordClassic(Person $person, Game $game, ?CarbonInterface $playedAt = null): ?Score
    {
        if ($game->type !== 'classic' || ! $game->path || ! $game->isVisibleTo($person)) {
            return null;
        }
        // A game finished offline is sent later with the time it was played
        // (Milestone 12): kept if it is from the last seven days and not in
        // the future (a minute's leeway for clocks), else it counts as now.
        $at = now();
        if ($playedAt !== null && $playedAt->greaterThan(now()->subDays(self::OFFLINE_DAYS)) && $playedAt->lessThanOrEqualTo(now()->addMinute())) {
            $at = Carbon::instance($playedAt)->min(now());
        }
        $gap = self::CLASSIC_GAP_MINUTES;
        $recent = Score::query()->where('person_id', $person->id)->where('game_id', $game->id)
            ->where('played_at', '>', $at->copy()->subMinutes($gap))->where('played_at', '<', $at->copy()->addMinutes($gap))->exists();
        if ($recent) {
            return null;
        }
        $score = Score::query()->create([
            'person_id' => $person->id, 'source' => Score::CLASSIC, 'game_id' => $game->id,
            'points' => self::CLASSIC_POINTS, 'played_at' => $at,
        ]);
        $this->badges->afterScore($score);

        return $score;
    }

    /** The league points this person earned in this live game, if any. */
    public function livePointsFor(LiveGame $game, Person $person): ?int
    {
        return Score::query()->where('live_game_id', $game->id)->where('person_id', $person->id)->value('points');
    }

    // ---- Standings ------------------------------------------------------------

    /**
     * Everyone in the family with their points this season, highest first.
     * Equal points share a place.
     *
     * @param  array{start: Carbon, end: Carbon}  $season
     * @return Collection<int, array{person: Person, points: int, games: int, rank: int}>
     */
    public function players(array $season): Collection
    {
        $totals = Score::query()->between($season['start'], $season['end'])
            ->selectRaw('person_id, SUM(points) AS total, COUNT(*) AS games')->groupBy('person_id')->get()
            ->keyBy('person_id');

        $rows = Person::query()->active()->with('home')->get()
            ->map(fn (Person $p) => [
                'person' => $p,
                'points' => (int) ($totals[$p->id]->total ?? 0),
                'games' => (int) ($totals[$p->id]->games ?? 0),
            ])
            ->sortBy([['points', 'desc'], [fn (array $a, array $b) => strcmp(mb_strtolower($a['person']->name), mb_strtolower($b['person']->name))]])
            ->values();

        return $this->ranked($rows);
    }

    /**
     * The houses (homes with at least one person), ranked by the average of
     * their people's points this season.
     *
     * @param  Collection<int, array{person: Person, points: int}>  $players  from players()
     * @return Collection<int, array{home: Home, points: int, people: int, rank: int}>
     */
    public function houses(Collection $players): Collection
    {
        $byHome = $players->filter(fn (array $r) => $r['person']->home?->active)->groupBy(fn (array $r) => $r['person']->home_id);

        $rows = Home::query()->active()->ordered()->get()
            ->filter(fn (Home $h) => $byHome->has($h->id))
            ->map(function (Home $h) use ($byHome) {
                $members = $byHome[$h->id];

                return ['home' => $h, 'points' => (int) round($members->sum('points') / $members->count()), 'people' => $members->count()];
            })
            ->sortBy([['points', 'desc'], [fn (array $a, array $b) => $a['home']->sort_order <=> $b['home']->sort_order ?: $a['home']->id <=> $b['home']->id]])
            ->values();

        return $this->ranked($rows);
    }

    /**
     * Adds places: equal points share a place (1, 1, 3).
     *
     * @template T of array{points: int}
     *
     * @param  Collection<int, T>  $rows  sorted, highest first
     * @return Collection<int, T&array{rank: int}>
     */
    private function ranked(Collection $rows): Collection
    {
        $rank = 0;
        $last = null;

        return $rows->map(function (array $row, int $i) use (&$rank, &$last) {
            if ($row['points'] !== $last) {
                $rank = $i + 1;
                $last = $row['points'];
            }

            return $row + ['rank' => $rank];
        });
    }
}
