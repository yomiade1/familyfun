<?php

namespace App\Live;

use App\Models\LiveAnswer;
use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Support\League;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The server owns every live game (docs/BUILD-PLAN.md, section 4).
 *
 * States: lobby → question → reveal → board → question … → finished. The
 * host starts the game and moves it on from the answer and the scoreboard;
 * a question closes by itself when its time is up or every player who is
 * there has answered. When the host has been away for 30 seconds, the server
 * moves the game on by itself.
 *
 * Nothing runs in the background to do this: every request about a game
 * first applies whatever is due (`tick`), players ask for the state when a
 * question's time is up, and a scheduled task (`live:tick`) catches the rest.
 * A change is made only when the game's `version` is still the one it was
 * read at, so two requests at the same moment cannot both move it on.
 *
 * Each change of state goes out on the game's presence channel. Sending is
 * best effort: when the socket server cannot be reached, players still get
 * every change by polling `GET /live/{code}/state`.
 */
class LiveGames
{
    public const REACT_EVENT = 'react';

    public const STATE_EVENT = 'state';

    /** Milliseconds since 1970, from the app's clock (which tests may fix). */
    public static function nowMs(): int
    {
        return (int) now()->getTimestampMs();
    }

    public function config(string $key): mixed
    {
        return config("live.$key");
    }

    // ---- Hosting and joining ---------------------------------------------

    /**
     * Questions a game of this pack would play: not flagged, and small
     * enough to send (a question saved before the Studio checked that, too
     * long to go in 1 KB, is left out).
     */
    public function playable(Pack $pack): Collection
    {
        return $pack->questions()->where('review_state', '!=', Pack::FLAGGED)->get()
            ->filter(fn (Question $q) => LiveFrame::questionFits($q->text, array_values($q->answers)))->values();
    }

    /**
     * Only published, unflagged packs with questions can be hosted. Any adult
     * or steward can host; a child can host only Learning packs.
     */
    public function canHost(Person $person, Pack $pack): bool
    {
        if (! $person->active || ! $pack->isPublished()) {
            return false;
        }
        if ($person->isChild() && $pack->shelf !== 'learning') {
            return false;
        }

        return $this->playable($pack)->isNotEmpty();
    }

    /** Makes a game with a fresh code; the host is its first player. */
    public function host(Person $host, Pack $pack): LiveGame
    {
        $this->closeExpired();
        $ids = $this->playable($pack)->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $now = self::nowMs();

        for ($try = 0; ; $try++) {
            $code = $this->freshCode();
            try {
                return DB::transaction(function () use ($host, $pack, $ids, $now, $code) {
                    $game = LiveGame::query()->create([
                        'code' => $code,
                        'pack_id' => $pack->id,
                        'host_id' => $host->id,
                        'state' => LiveGame::LOBBY,
                        'question_ids' => $ids,
                        'question_index' => -1,
                        'seconds' => $pack->seconds,
                        'state_at_ms' => $now,
                        'host_seen_ms' => $now,
                        'version' => 1,
                        'expires_at' => now()->addHours((int) $this->config('code_hours')),
                    ]);
                    $game->players()->create(['person_id' => $host->id, 'seen_ms' => $now]);

                    return $game;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($try >= 20) {
                    throw $e;
                }
            }
        }
    }

    /** The open game with this code, if there is one. */
    public function find(string $code): ?LiveGame
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return null;
        }

        return LiveGame::query()->open()->where('code', $code)->first();
    }

    /** Joins (or rejoins) a game. A player who comes back keeps their score. */
    public function join(LiveGame $game, Person $person): LivePlayer
    {
        $player = $this->player($game, $person);
        if ($player) {
            $this->seen($game, $player);

            return $player;
        }

        try {
            $player = $game->players()->create(['person_id' => $person->id, 'seen_ms' => self::nowMs()]);
        } catch (UniqueConstraintViolationException) {
            return $this->player($game, $person);
        }
        // Everyone's list of players changes.
        $this->bump($game);

        return $player;
    }

    public function player(LiveGame $game, Person $person): ?LivePlayer
    {
        return $game->players()->where('person_id', $person->id)->first();
    }

    /** Notes that a player (and, for the host, the host) is still there. */
    public function seen(LiveGame $game, LivePlayer $player): void
    {
        $now = self::nowMs();
        if (! $player->connected || $now - $player->seen_ms > 2000) {
            $player->forceFill(['seen_ms' => $now, 'connected' => true])->save();
        }
        if ($player->person_id === $game->host_id && $now - $game->host_seen_ms > 2000) {
            LiveGame::query()->whereKey($game->id)->update(['host_seen_ms' => $now]);
            $game->host_seen_ms = $now;
            $game->syncOriginalAttribute('host_seen_ms');
        }
    }

    // ---- Moving the game on ------------------------------------------------

    /** The host starts the game from the lobby. */
    public function start(LiveGame $game): bool
    {
        if ($game->state !== LiveGame::LOBBY || $game->players()->count() < (int) $this->config('min_players')) {
            return false;
        }

        return $this->toQuestion($game, 0, (int) $this->config('countdown_ms') + (int) $this->config('read_ms'));
    }

    /**
     * The host moves the game on: from the answer to the scoreboard, and from
     * the scoreboard to the next question or the podium. `$version` is the
     * version the host's screen showed, so a double tap moves it on once.
     */
    public function advance(LiveGame $game, int $version): bool
    {
        if ($game->version !== $version) {
            return false;
        }

        return match ($game->state) {
            LiveGame::REVEAL => $this->change($game, ['state' => LiveGame::BOARD]),
            LiveGame::BOARD => $this->afterBoard($game),
            default => false,
        };
    }

    /** Applies whatever is due by time: a question running out, an absent host, an expired code. */
    public function tick(LiveGame $game): LiveGame
    {
        for ($step = 0; $step < 4; $step++) {
            if ($game->isFinished()) {
                break;
            }
            $now = self::nowMs();
            if ($game->expires_at->isPast()) {
                $this->finish($game);

                continue;
            }
            $moved = match ($game->state) {
                LiveGame::QUESTION => ($now >= $game->started_at_ms + $game->durationMs() || $this->everyoneAnswered($game))
                    && $this->change($game, ['state' => LiveGame::REVEAL]),
                LiveGame::REVEAL, LiveGame::BOARD => $this->hostAwayStepDue($game, $now) && $this->advance($game, $game->version),
                default => false,
            };
            if (! $moved) {
                break;
            }
        }

        return $game;
    }

    /** True when the host has been away 30 seconds and this screen has shown long enough. */
    public function hostAwayStepDue(LiveGame $game, int $now): bool
    {
        return $now >= max($game->host_seen_ms + (int) $this->config('host_absent_ms'), $game->state_at_ms + (int) $this->config('auto_step_ms'));
    }

    private function afterBoard(LiveGame $game): bool
    {
        $next = $this->nextIndex($game);

        if ($next !== null) {
            return $this->toQuestion($game, $next, (int) $this->config('read_ms'));
        }
        // Played to the end: the scores go to the league (Milestone 8).
        // A game closed because its code expired is not counted.
        $finished = $this->finish($game);
        if ($finished) {
            app(League::class)->recordLive($game);
        }

        return $finished;
    }

    /** The next question still fit to show: one flagged or removed during the game is skipped. */
    private function nextIndex(LiveGame $game): ?int
    {
        $rest = array_slice($game->question_ids, $game->question_index + 1, null, true);
        if (! $rest) {
            return null;
        }
        $fit = Question::query()->whereIn('id', $rest)->where('review_state', '!=', Pack::FLAGGED)->pluck('id')->all();
        foreach ($rest as $index => $id) {
            if (in_array($id, $fit, false)) {
                return $index;
            }
        }

        return null;
    }

    private function toQuestion(LiveGame $game, int $index, int $leadMs): bool
    {
        $previous = $game->question_index;
        $moved = $this->change($game, [
            'state' => LiveGame::QUESTION,
            'question_index' => $index,
            'started_at_ms' => self::nowMs() + $leadMs,
        ]);
        if ($moved && $previous >= 0) {
            // A player who did not answer the last question has lost their run.
            $answered = LiveAnswer::query()->where('question_index', $previous)
                ->whereIn('live_player_id', $game->players()->select('id'))->select('live_player_id');
            $game->players()->whereNotIn('id', $answered)->update(['streak' => 0]);
        }

        return $moved;
    }

    private function finish(LiveGame $game): bool
    {
        return $this->change($game, ['state' => LiveGame::FINISHED, 'finished_at' => now()]);
    }

    /** Everyone who is there has answered the current question. */
    private function everyoneAnswered(LiveGame $game): bool
    {
        $since = self::nowMs() - (int) $this->config('connected_ms');
        $here = $game->players()->where('seen_ms', '>=', $since)->pluck('id');
        if ($here->isEmpty()) {
            return false;
        }
        $answered = LiveAnswer::query()->where('question_index', $game->question_index)->whereIn('live_player_id', $here)->count();

        return $answered >= $here->count();
    }

    /**
     * Makes a change only if nobody else has changed the game since it was
     * read, then tells the players. Returns false when someone else got there
     * first (the game is then reloaded).
     *
     * @param  array<string, mixed>  $changes
     */
    private function change(LiveGame $game, array $changes): bool
    {
        if (isset($changes['state']) && $changes['state'] !== $game->state) {
            $changes['state_at_ms'] = self::nowMs();
        }
        $changes['version'] = $game->version + 1;
        $changes['updated_at'] = now();

        $done = LiveGame::query()->whereKey($game->id)->where('version', $game->version)->update($changes);
        $game->refresh();
        if ($done !== 1) {
            return false;
        }
        $this->broadcast($game);

        return true;
    }

    /** A change the players should see without a change of state (someone joined, a late answer). */
    private function bump(LiveGame $game): void
    {
        LiveGame::query()->whereKey($game->id)->increment('version', 1, ['updated_at' => now()]);
        $game->refresh();
        $this->broadcast($game);
    }

    // ---- Answers -------------------------------------------------------------

    /**
     * A player's answer to question `$index`. Accepted while that question is
     * the game's current one (also just after it closes, within the grace),
     * once per player.
     *
     * @return string one of: ok, again (already answered), closed (not this question now), early, late, invalid
     */
    public function answer(LiveGame $game, LivePlayer $player, int $index, int $choice, ?int $clientMs): string
    {
        if (! in_array($game->state, [LiveGame::QUESTION, LiveGame::REVEAL, LiveGame::BOARD], true) || $game->question_index !== $index) {
            return 'closed';
        }
        $question = Question::withTrashed()->find($game->questionId());
        if (! $question || $choice < 0 || $choice >= count($question->answers)) {
            return 'invalid';
        }
        $serverMs = self::nowMs() - (int) $game->started_at_ms;
        if ($serverMs < -500) {
            return 'early';
        }
        $elapsed = Timing::accepted($clientMs, $serverMs, $game->durationMs(), (int) $this->config('grace_ms'));
        if ($elapsed === null) {
            return 'late';
        }

        try {
            DB::transaction(function () use ($player, $question, $index, $choice, $elapsed, $game) {
                // Write first, so the transaction holds the write lock before it reads
                // (on SQLite, a read then a write can meet another request half way).
                LivePlayer::query()->whereKey($player->id)->update(['updated_at' => now()]);
                $player->refresh();
                $correct = $choice === $question->correct;
                $streak = $correct ? $player->streak + 1 : 0;
                $points = Timing::points($correct, $elapsed, $game->durationMs(), $streak);
                LiveAnswer::query()->create([
                    'live_player_id' => $player->id,
                    'question_id' => $question->id,
                    'question_index' => $index,
                    'choice' => $choice,
                    'elapsed_ms' => $elapsed,
                    'correct' => $correct,
                    'points' => $points,
                ]);
                $player->forceFill(['score' => $player->score + $points, 'streak' => $streak])->save();
            });
        } catch (UniqueConstraintViolationException) {
            return 'again';
        }

        $this->seen($game, $player);
        if ($game->state === LiveGame::QUESTION) {
            $this->tick($game);
        } else {
            // Arrived just after the question closed, within the grace: the counts and scores change.
            $this->bump($game);
        }

        return 'ok';
    }

    // ---- Reactions -------------------------------------------------------------

    /** A reaction from the fixed set. Kept for a few seconds for players who poll. */
    public function react(LiveGame $game, LivePlayer $player, int $reaction): void
    {
        $key = "live.{$game->id}.reactions";
        $now = self::nowMs();
        $list = array_values(array_filter((array) Cache::get($key, []), fn ($r) => $r['t'] > $now - 8000));
        $seq = (int) Cache::get("$key.seq", 0) + 1;
        $list[] = ['n' => $seq, 't' => $now, 'e' => $reaction, 'p' => $player->person_id];
        Cache::put($key, array_slice($list, -12), 60);
        Cache::put("$key.seq", $seq, 3600);
        $this->send($game, self::REACT_EVENT, ['e' => $reaction, 'p' => $player->person_id, 'n' => $seq]);
    }

    /** @return list<array{n:int,e:int,p:int}> */
    public function reactions(LiveGame $game): array
    {
        $now = self::nowMs();

        return array_values(array_map(fn ($r) => ['n' => $r['n'], 'e' => $r['e'], 'p' => $r['p']],
            array_filter((array) Cache::get("live.{$game->id}.reactions", []), fn ($r) => $r['t'] > $now - 8000)));
    }

    // ---- What players see -------------------------------------------------------

    /**
     * The message every player gets when the state changes. Short keys keep
     * it small: a question's message must stay under 1 KB.
     *
     * - v version, s state, i question number (from 0), n questions in the game
     * - lobby: p players, l the newest players [id, name, avatar, city]
     * - question: q text, a answers, ms duration, w milliseconds until the answers open (negative once open)
     * - reveal: c correct answer, k how many chose each answer, r where it comes from, m 1 when that is a sermon, x 1 when its quote can be read
     * - board: b top players [id, score, points this question], p players, f 1 when it was the last question
     * - finished: b top players [id, score], p players
     *
     * @return array<string, mixed>
     */
    public function message(LiveGame $game): array
    {
        $base = ['v' => $game->version, 's' => $game->state, 'i' => $game->question_index, 'n' => count($game->question_ids)];

        return $base + match ($game->state) {
            LiveGame::LOBBY => $this->lobbyPart($game),
            LiveGame::QUESTION => $this->questionPart($game),
            LiveGame::REVEAL => $this->revealPart($game),
            LiveGame::BOARD => $this->boardPart($game, true),
            LiveGame::FINISHED => $this->boardPart($game, false),
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function lobbyPart(LiveGame $game): array
    {
        $players = $game->players()->with('person.home')->latest('id')->limit(30)->get();

        return ['p' => $game->players()->count(), 'l' => $players->reverse()->values()->map(fn (LivePlayer $p) => $this->rosterEntry($p))->all()];
    }

    /** @return array<string, mixed> */
    private function questionPart(LiveGame $game): array
    {
        $q = Question::withTrashed()->find($game->questionId());

        return [
            'q' => (string) $q?->text,
            'a' => array_values($q?->answers ?? []),
            'ms' => $game->durationMs(),
            'w' => (int) $game->started_at_ms - self::nowMs(),
        ];
    }

    /** @return array<string, mixed> */
    private function revealPart(LiveGame $game): array
    {
        $q = Question::withTrashed()->with('sermon')->find($game->questionId());
        $counts = array_fill(0, count($q?->answers ?? []), 0);
        $chosen = LiveAnswer::query()->where('question_index', $game->question_index)
            ->whereIn('live_player_id', $game->players()->select('id'))
            ->selectRaw('choice, count(*) as n')->groupBy('choice')->pluck('n', 'choice');
        foreach ($chosen as $choice => $n) {
            if (isset($counts[$choice])) {
                $counts[$choice] = (int) $n;
            }
        }

        return [
            'c' => (int) $q?->correct,
            'k' => $counts,
            'r' => $this->reference($q),
            'm' => $q && ! $q->ref_scripture && $q->sermon ? 1 : 0,
            'x' => $q && ! $q->ref_scripture && $q->sermon && $q->quote ? 1 : 0,
        ];
    }

    /**
     * Where a question comes from, in one short line: its Scripture, or its
     * sermon's title, code and paragraph number.
     */
    public function reference(?Question $q): ?string
    {
        if (! $q) {
            return null;
        }
        if ($q->ref_scripture) {
            return $q->ref_scripture;
        }
        if ($q->sermon) {
            return $q->sermon->title.' · '.$q->sermon->code.' · '.__('packs.practice.paragraph', ['n' => $q->ref_paragraph]);
        }

        return null;
    }

    /** @return array<string, mixed> */
    private function boardPart(LiveGame $game, bool $withGain): array
    {
        $top = $game->players()->orderByDesc('score')->orderBy('id')->limit((int) $this->config('board_size'))->get(['id', 'person_id', 'score']);
        $gains = $withGain
            ? LiveAnswer::query()->where('question_index', $game->question_index)->whereIn('live_player_id', $top->pluck('id'))->pluck('points', 'live_player_id')
            : collect();

        $part = [
            'b' => $top->map(fn (LivePlayer $p) => $withGain ? [$p->person_id, $p->score, (int) ($gains[$p->id] ?? 0)] : [$p->person_id, $p->score])->all(),
            'p' => $game->players()->count(),
        ];
        if ($withGain) {
            $part['f'] = $this->nextIndex($game) === null ? 1 : 0;
        }

        return $part;
    }

    /** @return array{0:int,1:string,2:string,3:string} [id, name, avatar, city] */
    private function rosterEntry(LivePlayer $p): array
    {
        return [$p->person_id, (string) $p->person?->name, (string) $p->person?->avatarEmoji(), (string) $p->person?->home?->city];
    }

    /**
     * Everything one player needs to draw the game, from any state: the
     * shared message, the players, and their own score and answer.
     *
     * @return array<string, mixed>
     */
    public function state(LiveGame $game, LivePlayer $player): array
    {
        $game->loadMissing('pack', 'host');
        $players = $game->players()->with('person.home')->orderBy('id')->get();
        $ranked = $players->sortBy([['score', 'desc'], ['id', 'asc']])->values();
        $mine = $game->question_index >= 0
            ? LiveAnswer::query()->where('live_player_id', $player->id)->where('question_index', $game->question_index)->first()
            : null;
        $answered = in_array($game->state, [LiveGame::QUESTION], true)
            ? LiveAnswer::query()->where('question_index', $game->question_index)->whereIn('live_player_id', $players->pluck('id'))->count()
            : null;

        return [
            'game' => $this->message($game),
            'code' => $game->code,
            'pack' => ['title' => $game->pack?->title, 'cover' => $game->pack?->cover],
            'host' => ['id' => $game->host_id, 'name' => $game->host?->name],
            'players' => $players->map(fn (LivePlayer $p) => $this->rosterEntry($p))->all(),
            'answered' => $answered,
            // Opened during an answer or a scoreboard: the question's words.
            'question' => in_array($game->state, [LiveGame::REVEAL, LiveGame::BOARD], true) ? $this->questionWords($game) : null,
            'me' => [
                'id' => $player->person_id,
                'score' => $player->score,
                'streak' => $player->streak,
                'rank' => $ranked->search(fn (LivePlayer $p) => $p->id === $player->id) + 1,
                'choice' => $mine?->choice,
                'points' => $mine?->points,
            ],
            // Milestone 8: the league points this player earned, on the podium.
            'league' => $game->isFinished() ? $this->leaguePart($game, $player) : null,
            'reactions' => $this->reactions($game),
            'again' => $game->isFinished() ? Cache::get("live.{$game->id}.again") : null,
        ];
    }

    /** @return array{points: int, house: string|null}|null */
    private function leaguePart(LiveGame $game, LivePlayer $player): ?array
    {
        $league = app(League::class);
        $points = $league->shown() && $player->person ? $league->livePointsFor($game, $player->person) : null;

        return $points === null ? null : ['points' => $points, 'house' => $player->person->home?->active ? $player->person->home->name : null];
    }

    /** @return array{q: string, a: list<string>} */
    private function questionWords(LiveGame $game): array
    {
        $q = Question::withTrashed()->find($game->questionId());

        return ['q' => (string) $q?->text, 'a' => array_values($q?->answers ?? [])];
    }

    /**
     * The quote of the question being shown, with its sermon, for "Read the
     * quote". Only once its answer has been shown.
     *
     * @return array<string, mixed>|null
     */
    public function quote(LiveGame $game): ?array
    {
        if (! in_array($game->state, [LiveGame::REVEAL, LiveGame::BOARD], true)) {
            return null;
        }
        $q = Question::withTrashed()->with('sermon')->find($game->questionId());
        if (! $q?->sermon || ! $q->quote) {
            return null;
        }

        return [
            'quote' => $q->quote,
            'title' => $q->sermon->title,
            'code' => $q->sermon->code,
            'paragraph' => $q->ref_paragraph,
            'date' => $q->sermon->date_text,
            'place' => $q->sermon->location,
        ];
    }

    /** The host has made a new game from the podium: players of the old one are offered its code. */
    public function offerAgain(LiveGame $old, LiveGame $new): void
    {
        Cache::put("live.{$old->id}.again", $new->code, now()->addHours(2));
        $this->bump($old);
    }

    // ---- Sending -------------------------------------------------------------

    public function broadcast(LiveGame $game): void
    {
        $this->send($game, self::STATE_EVENT, $this->message($game));
    }

    /**
     * The message as it goes inside the socket's frame (see LiveFrame).
     *
     * @param  array<string, mixed>  $payload
     */
    public static function encode(array $payload): string
    {
        return LiveFrame::encode($payload);
    }

    /** @param array<string, mixed> $payload */
    private function send(LiveGame $game, string $event, array $payload): void
    {
        try {
            $broadcaster = Broadcast::connection();
            if ($broadcaster instanceof PusherBroadcaster) {
                // Sent already encoded (LiveFrame): Reverb passes the text on as it is.
                $broadcaster->getPusher()->trigger([$game->channel()], $event, self::encode($payload), [], true);
            } else {
                $broadcaster->broadcast([$game->channel()], $event, $payload);
            }
        } catch (Throwable $e) {
            // Players who cannot be reached by the socket poll instead.
            Log::debug('Live game message not sent: '.$e->getMessage());
        }
    }

    // ---- Housekeeping ---------------------------------------------------------

    /** Ends games whose code has expired. */
    public function closeExpired(): int
    {
        $n = 0;
        LiveGame::query()->whereNull('finished_at')->where('expires_at', '<=', now())->each(function (LiveGame $game) use (&$n) {
            $n += $this->finish($game) ? 1 : 0;
        });

        return $n;
    }

    /** Applies what is due in every running game. */
    public function tickAll(): void
    {
        LiveGame::query()->whereNull('finished_at')->each(fn (LiveGame $game) => $this->tick($game));
        // Players not heard from for a while are shown as away.
        LivePlayer::query()->where('connected', true)
            ->where('seen_ms', '<', self::nowMs() - (int) $this->config('connected_ms'))
            ->update(['connected' => false]);
    }

    /** Removes games that finished more than 24 hours ago, with their players and answers. */
    public function prune(): int
    {
        $this->closeExpired();
        $old = LiveGame::query()->whereNotNull('finished_at')
            ->where('finished_at', '<', now()->subHours((int) $this->config('prune_hours')))->pluck('id');
        if ($old->isEmpty()) {
            return 0;
        }
        $players = LivePlayer::query()->whereIn('live_game_id', $old)->select('id');
        LiveAnswer::query()->whereIn('live_player_id', $players)->delete();
        LivePlayer::query()->whereIn('live_game_id', $old)->delete();

        return LiveGame::query()->whereIn('id', $old)->delete();
    }

    /** A six-digit code no unfinished game is using. */
    private function freshCode(): string
    {
        do {
            $code = (string) random_int(100000, 999999);
        } while (LiveGame::query()->whereNull('finished_at')->where('code', $code)->exists());

        return $code;
    }
}
