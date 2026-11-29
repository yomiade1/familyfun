<?php

namespace App\Support;

use App\Models\Badge;
use App\Models\LiveAnswer;
use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Score;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The badges and their rules. Each badge is earned once, for good, and is
 * checked when something that could earn it happens: a game is finished (a
 * score is written), a live game ends, or a quiz someone wrote is published.
 * Live games are pruned a day after they finish, so the rules about one game
 * are checked when it ends.
 *
 * The definitions are seeded into `badges` by BadgeSeeder; their names and
 * rules in words are in lang/en/league.php.
 */
class Badges
{
    /** Every badge: key => picture, in the order the League shows them. */
    public const DEFINITIONS = [
        'first_game' => '🎲',
        'keen' => '🎯',
        'champion' => '🏆',
        'on_fire' => '🔥',
        'perfect' => '💯',
        'globetrotter' => '🌍',
        'game_night' => '🗓️',
        'night_owl' => '🌙',
        'early_bird' => '🐦',
        'explorer' => '📚',
        'maker' => '🛠️',
    ];

    /** Keen player: this many games finished. */
    public const KEEN_GAMES = 10;

    /** On fire: this many right answers in a row in one live game. */
    public const ON_FIRE_RUN = 5;

    /** Perfect round: every question right, in a live game of at least this many. */
    public const PERFECT_QUESTIONS = 5;

    /** Globetrotter: players from this many homes in one live game. */
    public const GLOBETROTTER_HOMES = 5;

    /** Night owl: a game finished from 9 pm up to 4 am, the player's own time. */
    public const NIGHT_FROM = 21;

    public const NIGHT_UNTIL = 4;

    /** Early bird: a game finished from 5 am up to 7 am, the player's own time. */
    public const EARLY_FROM = 5;

    public const EARLY_UNTIL = 7;

    /** The shelves a person must have played from for Explorer. */
    public const SHELVES = ['bible', 'message', 'learning'];

    /** After a score is written: the badges about games finished. */
    public function afterScore(Score $score): void
    {
        $person = $score->person;
        if (! $person) {
            return;
        }
        $at = $score->played_at;
        $this->award($person, 'first_game', $at);

        if (Score::query()->where('person_id', $person->id)->count() >= self::KEEN_GAMES) {
            $this->award($person, 'keen', $at);
        }

        $hour = $at->copy()->setTimezone($person->timezone())->hour;
        if ($hour >= self::NIGHT_FROM || $hour < self::NIGHT_UNTIL) {
            $this->award($person, 'night_owl', $at);
        }
        if ($hour >= self::EARLY_FROM && $hour < self::EARLY_UNTIL) {
            $this->award($person, 'early_bird', $at);
        }

        if (count(array_intersect(self::SHELVES, $this->shelvesPlayed($person))) === count(self::SHELVES)) {
            $this->award($person, 'explorer', $at);
        }
    }

    /**
     * After a live game played to the end: the badges about that game, for
     * each player who scored in it (`$scores`), then those about games
     * finished.
     *
     * @param  Collection<int, Score>  $scores
     */
    public function afterLiveGame(LiveGame $game, Collection $scores): void
    {
        if ($scores->isEmpty()) {
            return;
        }
        $at = $game->finished_at ?? now();
        $players = LivePlayer::query()->with('person.home')->where('live_game_id', $game->id)->get()->keyBy('person_id');
        $scorers = $players->whereIn('person_id', $scores->pluck('person_id')->all());

        $top = (int) $scorers->max('score');
        $homes = $scorers->map(fn (LivePlayer $p) => $p->person?->home?->active ? $p->person->home_id : null)->filter()->unique()->count();
        $questions = count($game->question_ids);
        // The questions the game showed: those anyone answered. (A question
        // flagged during the game was skipped, and a run carries over it.)
        $shown = LiveAnswer::query()->whereIn('live_player_id', $players->pluck('id'))->distinct()->orderBy('question_index')->pluck('question_index')->all();

        foreach ($scorers as $player) {
            $person = $player->person;
            if (! $person) {
                continue;
            }
            if ($players->count() >= 2 && $top > 0 && $player->score === $top) {
                $this->award($person, 'champion', $at);
            }
            $answers = LiveAnswer::query()->where('live_player_id', $player->id)->orderBy('question_index')->get(['question_index', 'correct']);
            if ($this->longestRun($answers, $shown) >= self::ON_FIRE_RUN) {
                $this->award($person, 'on_fire', $at);
            }
            if ($questions >= self::PERFECT_QUESTIONS && $answers->where('correct', true)->count() >= $questions) {
                $this->award($person, 'perfect', $at);
            }
            if ($homes >= self::GLOBETROTTER_HOMES) {
                $this->award($person, 'globetrotter', $at);
            }
            if ($game->game_night_id !== null) {
                $this->award($person, 'game_night', $at);
            }
        }

        foreach ($scores as $score) {
            $this->afterScore($score);
        }
    }

    /** After a quiz is saved: Maker, when it is a family quiz the family can now play. */
    public function afterPack(Pack $pack): void
    {
        if ($pack->origin !== 'family' || ! $pack->author_id || $pack->status !== Pack::APPROVED || $pack->trashed()) {
            return;
        }
        $author = Person::query()->find($pack->author_id);
        if ($author && $pack->questions()->exists()) {
            $this->award($author, 'maker', $pack->approved_at ?? now());
        }
    }

    /** Gives a badge, once. True when it is new. */
    public function award(Person $person, string $key, ?Carbon $at = null): bool
    {
        $badge = Badge::query()->where('key', $key)->first();
        if (! $badge) {
            return false;
        }
        $at ??= now();

        return DB::table('badge_person')->insertOrIgnore([
            'badge_id' => $badge->id, 'person_id' => $person->id, 'awarded_at' => $at, 'created_at' => now(), 'updated_at' => now(),
        ]) === 1;
    }

    /**
     * Every badge, in order, with when this person earned it (null: not yet).
     *
     * @return Collection<int, array{badge: Badge, at: Carbon|null}>
     */
    public function for(Person $person): Collection
    {
        $earned = DB::table('badge_person')->where('person_id', $person->id)->pluck('awarded_at', 'badge_id');

        return Badge::query()->whereIn('key', array_keys(self::DEFINITIONS))->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Badge $b) => ['badge' => $b, 'at' => isset($earned[$b->id]) ? Carbon::parse($earned[$b->id]) : null]);
    }

    /**
     * The longest run of right answers in a row over the questions shown. A
     * question this player did not answer breaks the run, as in the game.
     *
     * @param  Collection<int, LiveAnswer>  $answers
     * @param  list<int>  $shown  question indexes, in order
     */
    private function longestRun(Collection $answers, array $shown): int
    {
        $right = $answers->where('correct', true)->pluck('question_index')->flip();
        $best = 0;
        $run = 0;
        foreach ($shown as $index) {
            $run = isset($right[$index]) ? $run + 1 : 0;
            $best = max($best, $run);
        }

        return $best;
    }

    /** @return list<string> the shelves of the quizzes and games this person has finished */
    private function shelvesPlayed(Person $person): array
    {
        $packs = DB::table('scores')->join('packs', 'packs.id', '=', 'scores.pack_id')
            ->where('scores.person_id', $person->id)->distinct()->pluck('packs.shelf');
        $games = DB::table('scores')->join('games', 'games.id', '=', 'scores.game_id')
            ->where('scores.person_id', $person->id)->distinct()->pluck('games.shelf');

        return $packs->concat($games)->unique()->values()->all();
    }
}
