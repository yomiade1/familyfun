<?php

use App\Live\LiveFrame;
use App\Live\LiveGames;
use App\Live\Timing;
use App\Models\LiveAnswer;
use App\Models\LiveGame;
use App\Models\LivePlayer;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Models\Sermon;
use App\Support\Packs;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

/*
 * Milestone 6: the live quiz protocol (docs/BUILD-PLAN.md, section 4).
 * The clock is fixed in these tests and moved by hand.
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-05 18:00:00', 'UTC'));
    $this->steward = completeSetup();
    $this->live = app(LiveGames::class);
});

afterEach(fn () => Carbon::setTestNow());

/** A published pack of `$n` questions; the right answer is always the second. */
function livePack(string $shelf = 'learning', int $n = 3, int $seconds = 15, array $overrides = []): Pack
{
    $pack = Pack::query()->create($overrides + [
        'title' => 'Capitals', 'shelf' => $shelf, 'cover' => '🌍', 'seconds' => $seconds, 'status' => Pack::APPROVED,
        'origin' => 'family', 'review_state' => 'unreviewed',
    ]);
    for ($i = 0; $i < $n; $i++) {
        $pack->questions()->create([
            'text' => "Question number $i?", 'answers' => ['Wrong', 'Right', 'Also wrong', 'No'], 'correct' => 1, 'sort_order' => $i,
            'ref_scripture' => $shelf === 'bible' ? 'Genesis 1:1' : null,
        ]);
    }

    return $pack;
}

function advanceClock(int $ms): void
{
    Carbon::setTestNow(now()->addMilliseconds($ms));
}

/** Moves the clock to the moment the current question's answers open. */
function openAnswers(LiveGame $game): void
{
    $game->refresh();
    Carbon::setTestNow(Carbon::createFromTimestampMs($game->started_at_ms));
}

function startedGame(int $players = 2, string $shelf = 'learning', int $n = 3): array
{
    $host = test()->steward;
    $game = test()->live->host($host, livePack($shelf, $n));
    $people = [$host];
    for ($i = 1; $i < $players; $i++) {
        $p = Person::factory()->create();
        test()->live->join($game, $p);
        $people[] = $p;
    }
    expect(test()->live->start($game->refresh()))->toBeTrue();
    openAnswers($game);

    return [$game->refresh(), $people];
}

function playerOf(LiveGame $game, Person $person): LivePlayer
{
    return $game->players()->where('person_id', $person->id)->firstOrFail();
}

// ---- Timing and points ---------------------------------------------------------

it('accepts the client\'s time when plausible, and its own otherwise', function () {
    // Plausible: not negative, not longer than the question, arrived within the question plus 8 seconds.
    expect(Timing::accepted(4000, 6000, 15000, 8000))->toBe(4000)
        ->and(Timing::accepted(4000, 23000, 15000, 8000))->toBe(4000)
        // Negative, or longer than the question: the server's own time.
        ->and(Timing::accepted(-50, 3000, 15000, 8000))->toBe(3000)
        ->and(Timing::accepted(16000, 9000, 15000, 8000))->toBe(9000)
        ->and(Timing::accepted(null, 9000, 15000, 8000))->toBe(9000)
        // Arrived after the grace: the server's own time, which is too late.
        ->and(Timing::accepted(4000, 23001, 15000, 8000))->toBeNull()
        ->and(Timing::accepted(-1, 15001, 15000, 8000))->toBeNull();
});

it('scores 500 for a correct answer, up to 500 for speed and up to 300 for a run', function () {
    expect(Timing::points(false, 0, 15000, 3))->toBe(0)
        ->and(Timing::points(true, 0, 15000, 1))->toBe(1000)
        ->and(Timing::points(true, 15000, 15000, 1))->toBe(500)
        ->and(Timing::points(true, 7500, 15000, 1))->toBe(750)
        ->and(Timing::points(true, 7500, 15000, 2))->toBe(850)
        ->and(Timing::points(true, 7500, 15000, 4))->toBe(1050)
        ->and(Timing::points(true, 7500, 15000, 9))->toBe(1050);
});

// ---- Hosting -------------------------------------------------------------------------

it('lets any grown-up host a published pack, and a child only Learning packs', function () {
    $adult = Person::factory()->create();
    $child = Person::factory()->child($adult)->create();
    $bible = livePack('bible');
    $learning = livePack('learning');

    expect($this->live->canHost($adult, $bible))->toBeTrue()
        ->and($this->live->canHost($this->steward, $bible))->toBeTrue()
        ->and($this->live->canHost($child, $learning))->toBeTrue()
        ->and($this->live->canHost($child, $bible))->toBeFalse()
        ->and($this->live->canHost($child, livePack('message')))->toBeFalse();

    $this->actingAs($child)->post('/live', ['pack' => $bible->id])->assertForbidden();
    $this->actingAs($child)->post('/live', ['pack' => $learning->id])->assertRedirect();
    expect(LiveGame::query()->where('host_id', $child->id)->count())->toBe(1);
});

it('hosts only published, unflagged packs with questions', function () {
    $adult = Person::factory()->create();
    $draft = livePack(overrides: ['status' => Pack::DRAFT, 'author_id' => $adult->id]);
    $pending = livePack(overrides: ['status' => Pack::PENDING]);
    $flagged = livePack(overrides: ['review_state' => Pack::FLAGGED]);
    $empty = livePack(n: 0);
    $removed = livePack();
    $removed->delete();
    $allFlagged = livePack(n: 1);
    $allFlagged->questions()->update(['review_state' => Pack::FLAGGED]);

    foreach ([$draft, $pending, $flagged, $empty, $removed, $allFlagged] as $pack) {
        expect($this->live->canHost($this->steward, $pack))->toBeFalse();
        $status = $this->actingAs($this->steward)->post('/live', ['pack' => $pack->id])->status();
        expect($status)->toBeIn([403, 404]);
    }
    expect(LiveGame::query()->count())->toBe(0);
});

it('leaves flagged questions out of a hosted game', function () {
    $pack = livePack(n: 3);
    $pack->questions()->orderBy('id')->first()->update(['review_state' => Pack::FLAGGED]);
    $game = $this->live->host($this->steward, $pack);

    expect($game->question_ids)->toHaveCount(2);
});

it('makes six-digit codes, unique among unfinished games, that expire after two hours', function () {
    $pack = livePack();
    $codes = collect(range(1, 30))->map(fn () => $this->live->host($this->steward, $pack)->code);

    expect($codes->every(fn ($c) => preg_match('/^\d{6}$/', $c) === 1))->toBeTrue()
        ->and($codes->unique())->toHaveCount(30);

    $game = LiveGame::query()->first();
    expect($this->live->find($game->code)?->id)->toBe($game->id);
    Carbon::setTestNow(now()->addHours(2)->addSecond());
    expect($this->live->find($game->code))->toBeNull();
    $this->live->closeExpired();
    expect($game->refresh()->state)->toBe(LiveGame::FINISHED);
});

it('refuses a second unfinished game with the same code at the database', function () {
    $game = $this->live->host($this->steward, livePack());
    expect(fn () => LiveGame::query()->create(array_merge($game->only(['pack_id', 'host_id', 'question_ids', 'seconds', 'state_at_ms', 'host_seen_ms', 'expires_at']), ['code' => $game->code])))
        ->toThrow(UniqueConstraintViolationException::class);
});

// ---- Joining -------------------------------------------------------------------------

it('joins by code with POST /live/join, from Home and the landing page', function () {
    $game = $this->live->host($this->steward, livePack());
    $adult = Person::factory()->create();

    $this->actingAs($adult)->post('/live/join', ['code' => substr($game->code, 0, 3).' '.substr($game->code, 3)])
        ->assertRedirect("/live/{$game->code}");
    expect($game->players()->count())->toBe(2);

    // Joining again is the same player.
    $this->actingAs($adult)->post('/live/join', ['code' => $game->code])->assertRedirect("/live/{$game->code}");
    expect($game->players()->count())->toBe(2);

    $this->actingAs($adult)->from('/home')->post('/live/join', ['code' => '000000'])
        ->assertRedirect('/home')->assertSessionHas('join_error', __('live.join.not_found'));
    $this->actingAs($adult)->from('/home')->post('/live/join', ['code' => '12'])
        ->assertSessionHas('join_error', __('live.join.short'));
});

it('shows the join box on Home, and the landing page joins when signed in', function () {
    $this->actingAs($this->steward)->get('/home')->assertOk()->assertSee('action="/live/join"', false)->assertSee(__('live.join.title'));
    $this->actingAs($this->steward)->get('/')->assertOk()->assertSee('data-join="post"', false);
    app('auth')->forgetGuards();
    $this->flushSession();
    $this->get('/')->assertOk()->assertSee('data-join="none"', false);
});

it('sends the landing page\'s signed-out form through sign-in to the game', function () {
    $game = $this->live->host($this->steward, livePack());
    $adult = Person::factory()->create();

    $this->get("/join?code={$game->code}")->assertRedirect('/');
    $this->actingAs($adult)->get("/join?code={$game->code}")->assertRedirect("/live/{$game->code}");
    // Not yet a player: the game's page offers to join.
    $this->actingAs($adult)->get("/live/{$game->code}")->assertOk()->assertSee(__('live.join.confirm'));
    $this->actingAs($adult)->get('/join?code=999999')->assertRedirect('/home');
});

it('answers a player\'s state only to players', function () {
    $game = $this->live->host($this->steward, livePack());
    $other = Person::factory()->create();

    $this->actingAs($other)->getJson("/live/{$game->code}/state")->assertForbidden();
    $this->actingAs($other)->postJson("/live/{$game->code}/answer", ['i' => 0, 'choice' => 0, 'ms' => 10])->assertForbidden();
    $this->actingAs($this->steward)->getJson("/live/{$game->code}/state")->assertOk()
        ->assertJsonPath('game.s', 'lobby')->assertJsonPath('code', $game->code)->assertJsonPath('me.id', $this->steward->id);
});

// ---- Playing -------------------------------------------------------------------------

it('plays a whole game through the protocol, and the scores add up', function () {
    $host = $this->steward;
    $adult = Person::factory()->create();
    $game = $this->live->host($host, livePack(n: 2, seconds: 10));
    $this->actingAs($adult)->post('/live/join', ['code' => $game->code]);

    // Only the host starts it, and not alone.
    $this->actingAs($adult)->postJson("/live/{$game->code}/advance", ['v' => $game->refresh()->version])->assertForbidden();
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $game->version])->assertOk()->assertJsonPath('done', true);
    $state = $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertOk()->json();
    expect($state['game']['s'])->toBe('question')
        ->and($state['game']['q'])->toBe('Question number 0?')
        ->and($state['game']['a'])->toBe(['Wrong', 'Right', 'Also wrong', 'No'])
        ->and($state['game'])->not->toHaveKey('c')   // never the right answer before the reveal
        ->and($state['game']['w'])->toBe(5000);       // "3, 2, 1" and the question on its own

    openAnswers($game);
    advanceClock(2000);
    // The host answers right after 2 seconds of 10 (says 1.5); the adult wrong.
    $this->actingAs($host)->postJson("/live/{$game->code}/answer", ['i' => 0, 'choice' => 1, 'ms' => 1500])->assertJsonPath('result', 'ok');
    $this->actingAs($host)->postJson("/live/{$game->code}/answer", ['i' => 0, 'choice' => 2, 'ms' => 1500])->assertJsonPath('result', 'again');
    $this->actingAs($adult)->postJson("/live/{$game->code}/answer", ['i' => 0, 'choice' => 0, 'ms' => 1900])->assertJsonPath('result', 'ok');

    // Everyone has answered: the answer is shown at once.
    $reveal = $this->actingAs($adult)->getJson("/live/{$game->code}/state")->json();
    expect($reveal['game']['s'])->toBe('reveal')
        ->and($reveal['game']['c'])->toBe(1)
        ->and($reveal['game']['k'])->toBe([1, 1, 0, 0])
        ->and($reveal['me']['choice'])->toBe(0)
        ->and($reveal['me']['points'])->toBe(0)
        ->and($reveal['question']['q'])->toBe('Question number 0?');
    $first = 500 + (int) round(500 * (1 - 1500 / 10000));
    expect(playerOf($game, $host)->score)->toBe($first);

    // Host: scoreboard, then the next question. A stale version moves nothing.
    $v = $game->refresh()->version;
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v - 1])->assertJsonPath('done', false);
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v])->assertJsonPath('done', true);
    expect($game->refresh()->state)->toBe('board');
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v])->assertJsonPath('done', false);
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v + 1])->assertJsonPath('done', true);
    expect($game->refresh()->state)->toBe('question')->and($game->question_index)->toBe(1)
        ->and($game->started_at_ms - LiveGames::nowMs())->toBe(2000);

    // Second question: nobody answers; time runs out by itself.
    openAnswers($game);
    advanceClock(10_000);
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('game.s', 'reveal');

    $v = $game->refresh()->version;
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v]);
    $board = $this->actingAs($adult)->getJson("/live/{$game->code}/state")->json('game');
    expect($board['s'])->toBe('board')->and($board['f'])->toBe(1);
    $this->actingAs($host)->postJson("/live/{$game->code}/advance", ['v' => $v + 1]);

    $final = $this->actingAs($adult)->getJson("/live/{$game->code}/state")->json();
    expect($final['game']['s'])->toBe('finished')
        ->and($final['game']['b'])->toBe([[$host->id, $first], [$adult->id, 0]])
        ->and($final['me']['rank'])->toBe(2);
    expect($game->refresh()->finished_at)->not->toBeNull();
});

it('adds 100 a question for a run of correct answers after the first, at most 300', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 6);
    $points = [];
    for ($i = 0; $i < 6; $i++) {
        openAnswers($game);
        advanceClock(1000);
        expect($this->live->answer($game->refresh(), playerOf($game, $host), $i, 1, 0))->toBe('ok');
        $this->live->answer($game->refresh(), playerOf($game, $adult), $i, $i === 2 ? 0 : 1, 0);
        $points[] = LiveAnswer::query()->where('live_player_id', playerOf($game, $adult)->id)->where('question_index', $i)->value('points');
        $this->live->advance($game->refresh(), $game->version);
        $this->live->advance($game->refresh(), $game->version);
    }
    // The adult's run: 1, 2, wrong, 1, 2, 3.
    expect($points)->toBe([1000, 1100, 0, 1000, 1100, 1200]);
    expect(playerOf($game, $host)->score)->toBe(1000 + 1100 + 1200 + 1300 + 1300 + 1300);
});

it('ends a run when a player does not answer a question at all', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 3);
    $this->live->answer($game, playerOf($game, $adult), 0, 1, 0);
    $this->live->answer($game->refresh(), playerOf($game, $host), 0, 1, 0);
    $this->live->advance($game->refresh(), $game->version);
    $this->live->advance($game->refresh(), $game->version);
    // Question 1: the adult does not answer.
    openAnswers($game);
    advanceClock(15_000);
    $this->live->tick($game->refresh());
    expect($game->state)->toBe('reveal');
    $this->live->advance($game, $game->version);
    $this->live->advance($game->refresh(), $game->version);
    expect(playerOf($game, $adult)->streak)->toBe(0);
    openAnswers($game);
    $this->live->answer($game->refresh(), playerOf($game, $adult), 2, 1, 0);
    expect(LiveAnswer::query()->where('question_index', 2)->where('live_player_id', playerOf($game, $adult)->id)->value('points'))->toBe(1000);
});

it('handles late and implausible answer times as specified', function () {
    [$game, [$host, $adult]] = startedGame(3, n: 1);
    $third = Person::query()->latest('id')->first();

    // Implausible client time (longer than the question): the server's own time is used.
    advanceClock(3000);
    expect($this->live->answer($game, playerOf($game, $host), 0, 1, 99_999))->toBe('ok');
    expect(LiveAnswer::query()->where('live_player_id', playerOf($game, $host)->id)->value('elapsed_ms'))->toBe(3000);

    // Negative client time: the server's own time.
    expect($this->live->answer($game->refresh(), playerOf($game, $adult), 0, 1, -200))->toBe('ok');
    expect(LiveAnswer::query()->where('live_player_id', playerOf($game, $adult)->id)->value('elapsed_ms'))->toBe(3000);

    // Plausible but slow to arrive: within the question plus 8 seconds the client's time counts,
    // even though the question has closed in the meantime.
    advanceClock(12_000 + 7_000 - 3000); // 16 s after the answers opened (15 s question)
    $this->live->tick($game->refresh());
    expect($game->state)->toBe('reveal');
    expect($this->live->answer($game, playerOf($game, $third), 0, 1, 14_000))->toBe('ok');
    expect(LiveAnswer::query()->where('live_player_id', playerOf($game, $third)->id)->value('elapsed_ms'))->toBe(14_000);
    // ... and the counts change for everyone.
    expect($this->live->message($game->refresh())['k'])->toBe([0, 3, 0, 0]);
});

it('refuses answers that arrive after the grace, for the wrong question, before the answers open, or twice', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 2);

    expect($this->live->answer($game, playerOf($game, $host), 1, 1, 100))->toBe('closed');

    advanceClock(-1000);
    expect($this->live->answer($game->refresh(), playerOf($game, $host), 0, 1, 100))->toBe('early');

    advanceClock(1000 + 15_000 + 8_001);
    expect($this->live->answer($game->refresh(), playerOf($game, $host), 0, 1, 100))->toBe('late');
    expect(LiveAnswer::query()->count())->toBe(0);

    $this->actingAs($adult)->postJson("/live/{$game->code}/answer", ['i' => 0, 'choice' => 7, 'ms' => 1])->assertUnprocessable();
});

it('closes a question once everyone who is there has answered, without waiting for players who have gone', function () {
    [$game, [$host, $adult, $gone]] = startedGame(3, n: 1);
    // The third player was last heard from 30 seconds ago.
    playerOf($game, $gone)->forceFill(['seen_ms' => LiveGames::nowMs() - 30_000])->save();
    $this->live->answer($game, playerOf($game, $host), 0, 1, 500);
    expect($game->refresh()->state)->toBe('question');
    $this->live->answer($game, playerOf($game, $adult), 0, 1, 500);
    expect($game->refresh()->state)->toBe('reveal');
});

it('keeps the score of a player who drops out and comes back two questions later', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 4);
    $this->live->answer($game, playerOf($game, $adult), 0, 1, 1000);
    $this->live->answer($game->refresh(), playerOf($game, $host), 0, 1, 1000);
    $kept = playerOf($game, $adult)->score;
    expect($kept)->toBeGreaterThan(0);

    // The adult goes away; the host plays on for two questions, and their time runs out.
    for ($i = 1; $i <= 2; $i++) {
        $this->live->advance($game->refresh(), $game->version);
        $this->live->advance($game->refresh(), $game->version);
        openAnswers($game);
        advanceClock(1000);
        expect($this->live->answer($game->refresh(), playerOf($game, $host), $i, 1, 500))->toBe('ok');
        advanceClock(15_000);
        expect($this->live->tick($game->refresh())->state)->toBe('reveal');
    }
    $this->live->advance($game->refresh(), $game->version);
    $this->live->advance($game->refresh(), $game->version);

    // Back again: joining again is the same player, with the same score.
    $this->actingAs($adult)->post('/live/join', ['code' => $game->code])->assertRedirect("/live/{$game->code}");
    $state = $this->actingAs($adult)->getJson("/live/{$game->code}/state")->json();
    expect($state['me']['score'])->toBe($kept)
        ->and($state['game']['s'])->toBe('question')
        ->and($state['game']['i'])->toBe(3)
        ->and($game->players()->count())->toBe(2);
});

it('moves on by itself when the host has been away for 30 seconds', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 2);
    $this->live->answer($game, playerOf($game, $adult), 0, 1, 100);
    $this->live->answer($game->refresh(), playerOf($game, $host), 0, 1, 100);
    expect($game->refresh()->state)->toBe('reveal');

    // The host is still there: nothing moves, however long the answer shows.
    advanceClock(29_000);
    $this->actingAs($host)->getJson("/live/{$game->code}/state");
    advanceClock(29_000);
    expect($this->live->tick($game->refresh())->state)->toBe('reveal');

    // The host goes quiet (last seen 29 seconds ago). 30 seconds after, the game moves on.
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('game.s', 'reveal');
    advanceClock(1_000);
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('game.s', 'board');
    // Each later screen shows for a few seconds before the next.
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('game.s', 'board');
    advanceClock(8_000);
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('game.s', 'question');
});

it('moves games on from the scheduled task when nobody is asking', function () {
    [$game] = startedGame(2, n: 1);
    advanceClock(15_000);
    Artisan::call('live:tick');
    expect($game->refresh()->state)->toBe('reveal');
});

it('skips a question flagged during the game', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 3);
    Question::query()->find($game->question_ids[1])->update(['review_state' => Pack::FLAGGED]);
    advanceClock(15_000);
    $this->live->tick($game->refresh());
    $this->live->advance($game, $game->version);
    $this->live->advance($game->refresh(), $game->version);
    expect($game->refresh()->question_index)->toBe(2);
});

it('polls cheaply: nothing is sent when nothing has changed', function () {
    $game = $this->live->host($this->steward, livePack());
    $v = $game->version;
    $this->actingAs($this->steward)->getJson("/live/{$game->code}/state?v={$v}&r=0")->assertOk()->assertExactJson(['same' => true]);
    $this->live->join($game, Person::factory()->create());
    $this->actingAs($this->steward)->getJson("/live/{$game->code}/state?v={$v}&r=0")->assertOk()->assertJsonPath('game.p', 2);
});

it('takes reactions from the fixed set only', function () {
    $game = $this->live->host($this->steward, livePack());
    $this->actingAs($this->steward)->postJson("/live/{$game->code}/react", ['e' => 2])->assertOk();
    $this->actingAs($this->steward)->postJson("/live/{$game->code}/react", ['e' => 99])->assertUnprocessable();
    expect($this->live->reactions($game))->toHaveCount(1)->and($this->live->reactions($game)[0]['e'])->toBe(2);
});

// ---- The reference, and the quote -------------------------------------------------------

it('shows the reference with the answer, and the quote on request, never before the answer', function () {
    $sermon = Sermon::query()->create(['code' => '53-0729', 'title' => 'A Test Sermon', 'date_text' => '53-0729', 'location' => 'Jeffersonville, IN']);
    $pack = livePack('message', 1);
    $pack->questions()->update(['sermon_id' => $sermon->id, 'ref_paragraph' => 12, 'quote' => 'And the people went down to the river.']);
    $adult = Person::factory()->create();
    $game = $this->live->host($this->steward, $pack);
    $this->live->join($game, $adult);
    $this->live->start($game->refresh());

    $this->actingAs($adult)->getJson("/live/{$game->code}/quote")->assertNotFound();
    openAnswers($game);
    $this->live->answer($game->refresh(), playerOf($game, $adult), 0, 1, 100);
    $this->live->answer($game->refresh(), playerOf($game, $this->steward), 0, 1, 100);

    $msg = $this->live->message($game->refresh());
    expect($msg['r'])->toBe('A Test Sermon · 53-0729 · paragraph 12')->and($msg['m'])->toBe(1)->and($msg['x'])->toBe(1);
    $this->actingAs($adult)->getJson("/live/{$game->code}/quote")->assertOk()
        ->assertJsonPath('quote', 'And the people went down to the river.')
        ->assertJsonPath('code', '53-0729')->assertJsonPath('paragraph', 12)->assertJsonPath('title', 'A Test Sermon');
});

// ---- The 1 KB budget ------------------------------------------------------------------

/** The bytes a player receives for one message: Reverb's frame, exactly as it is written to the socket. */
function frameBytes(LiveGame $game, array $payload): int
{
    return LiveFrame::bytes($game->channel(), 'state', $payload);
}

/**
 * The longest question the Studio accepts written entirely in one kind of
 * text: the question and all four answers at the same fraction of their
 * longest allowed length, as large as the Studio will save.
 *
 * @return array{text: string, answers: list<string>, refusedAtMax: bool}
 */
function longestAccepted(string $unit): array
{
    $packs = app(Packs::class);
    $make = function (float $f) use ($unit) {
        $q = max(1, (int) floor(config('familyfun.question_max') * $f));
        $a = max(1, (int) floor(config('familyfun.answer_max') * $f));
        $answers = [];
        foreach (range(1, 4) as $n) {
            // Different answers (the Studio refuses two the same): a number, then the text.
            $answers[] = mb_substr($n.str_repeat($unit, 200), 0, $a);
        }

        return ['text' => mb_substr(str_repeat($unit, 200), 0, $q), 'answers' => $answers];
    };
    $accepted = function (array $q) use ($packs) {
        $data = $packs->clean(['title' => 'Long', 'shelf' => 'learning', 'questions' => [['text' => $q['text'], 'answers' => $q['answers'], 'correct' => 0]]]);
        $errors = $packs->errors($data);
        expect($errors->keys())->toBeIn([[], ['questions.0.text']]);

        return $errors->isEmpty();
    };
    $refusedAtMax = ! $accepted($make(1.0));
    for ($f = 1.0; $f > 0; $f -= 0.01) {
        if ($accepted($q = $make($f))) {
            return $q + ['refusedAtMax' => $refusedAtMax];
        }
    }
    throw new RuntimeException('nothing accepted');
}

it('sends every question the Studio can save in a frame under 1 KB, even at the worst case', function () {
    // Every kind of text: plain letters, a family's mixed writing, all accented
    // letters, Yoruba with tone marks, Chinese, emoji, quotation marks, backslashes.
    $kinds = ['plain' => 'w', 'mixed' => 'Ọmọ “Adéyẹmí” ní Èkó — who went to the river? 🌊 ', 'accents' => 'é',
        'yoruba' => 'ọ́', 'chinese' => '中', 'emoji' => '😀', 'quotes' => '"', 'backslashes' => '\\'];
    $pack = livePack(n: 0, seconds: 30);
    $refused = [];
    foreach ($kinds as $kind => $unit) {
        $q = longestAccepted($unit);
        $refused[$kind] = $q['refusedAtMax'];
        $pack->questions()->create(['text' => $q['text'], 'answers' => $q['answers'], 'correct' => 0]);
    }
    // Plain writing at the very longest the Studio allows is never refused; the worst cases are.
    expect($refused['plain'])->toBeFalse()->and($refused['mixed'])->toBeFalse()
        ->and($refused['accents'])->toBeTrue()->and($refused['emoji'])->toBeTrue();

    // A big game, so the numbers beside the question are large too.
    $people = Person::factory()->count(11)->create();
    $game = $this->live->host($this->steward, $pack);
    expect($game->question_ids)->toHaveCount(count($kinds));
    $people->each(fn ($p) => $this->live->join($game, $p));
    LiveGame::query()->whereKey($game->id)->update(['version' => 9_999_000]);
    $this->live->start($game->refresh());

    $frames = [];
    foreach (array_keys($kinds) as $i => $kind) {
        $game->refresh();
        expect($game->state)->toBe('question')->and($game->question_index)->toBe($i);
        $message = $this->live->message($game);
        expect(LiveFrame::decode(LiveFrame::encode($message)))->toBe($message);
        $frames["question $kind"] = frameBytes($game, $message);
        openAnswers($game);
        advanceClock(30_000);
        $this->live->tick($game);
        $frames["reveal $kind"] = frameBytes($game, $this->live->message($game));
        $this->live->advance($game, $game->version);
        $frames["board $kind"] = frameBytes($game, $this->live->message($game));
        $this->live->advance($game, $game->version);
    }
    $frames['finished'] = frameBytes($game->refresh(), $this->live->message($game));

    foreach ($frames as $kind => $bytes) {
        expect($bytes, $kind)->toBeLessThan(1024);
    }
});

it('tells the author when a question is too long to play live', function () {
    $data = app(Packs::class)->clean(['title' => 'Long', 'shelf' => 'learning', 'questions' => [[
        'text' => str_repeat('é', 120), 'answers' => [str_repeat('a', 60), str_repeat('é', 60), str_repeat('ü', 60), str_repeat('ö', 60)], 'correct' => 0,
    ]]]);
    expect(app(Packs::class)->errors($data)->get('questions.0.text'))
        ->toBe([__('studio.errors.too_long_live', ['n' => 1])]);
});

it('leaves out of a game an older question too long to send', function () {
    $pack = livePack(n: 2);
    $pack->questions()->create(['text' => str_repeat('😀', 120), 'answers' => array_fill(0, 4, str_repeat('😀', 60)), 'correct' => 0]);
    $game = $this->live->host($this->steward, $pack);
    expect($game->question_ids)->toHaveCount(2);
});

it('keeps every starter pack\'s question messages under 1 KB', function () {
    $this->seed(DatabaseSeeder::class);
    $largest = 0;
    Question::query()->with('pack')->each(function (Question $q) use (&$largest) {
        $game = new LiveGame(['code' => '123456', 'state' => 'question', 'question_ids' => [$q->id], 'question_index' => 0, 'seconds' => 30, 'started_at_ms' => LiveGames::nowMs() + 5000, 'version' => 99]);
        $game->id = 99_999;
        $largest = max($largest, frameBytes($game, $this->live->message($game)));
    });
    expect($largest)->toBeGreaterThan(0)->toBeLessThan(1024);
});

// ---- Housekeeping -------------------------------------------------------------------------

it('removes finished games after 24 hours, with their players and answers', function () {
    [$game, [$host]] = startedGame(2, n: 1);
    $this->live->answer($game, playerOf($game, $host), 0, 1, 100);
    $game->forceFill(['state' => 'finished', 'finished_at' => now()])->save();
    $open = $this->live->host($host, livePack());

    Carbon::setTestNow(now()->addHours(23));
    Artisan::call('live:prune');
    expect(LiveGame::query()->whereKey($game->id)->exists())->toBeTrue();

    Carbon::setTestNow(now()->addHours(2));
    Artisan::call('live:prune');
    expect(LiveGame::query()->whereKey($game->id)->exists())->toBeFalse()
        ->and(LivePlayer::query()->where('live_game_id', $game->id)->count())->toBe(0)
        ->and(LiveAnswer::query()->count())->toBe(0);
    // The other game's code expired after two hours: it is finished now, and pruned a day later.
    expect($open->refresh()->state)->toBe('finished');
});

it('schedules the pruning and the ticking', function () {
    $events = collect(app(Schedule::class)->events())->map(fn ($e) => $e->command);
    expect($events->contains(fn ($c) => str_contains($c, 'live:prune')))->toBeTrue()
        ->and($events->contains(fn ($c) => str_contains($c, 'live:tick')))->toBeTrue();
});

// ---- The socket -------------------------------------------------------------------------

it('lets only a game\'s players listen on its presence channel', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.secret' => 'test-secret']);
    app('Illuminate\Broadcasting\BroadcastManager')->purge('reverb');
    require base_path('routes/channels.php');
    $game = $this->live->host($this->steward, livePack());
    $other = Person::factory()->create();

    $ok = $this->actingAs($this->steward)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $game->channel()])
        ->assertOk()->json();
    expect($ok['auth'])->toStartWith('familyfun:')
        ->and(json_decode($ok['channel_data'], true)['user_info']['name'])->toBe('Auntie Ada');
    $this->actingAs($other)->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $game->channel()])->assertForbidden();
    app('auth')->forgetGuards();
    $this->flushSession();
    $this->postJson('/broadcasting/auth', ['socket_id' => '123.456', 'channel_name' => $game->channel()])->assertUnauthorized();
});

it('still plays when the socket server cannot be reached', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.secret' => 'x',
        'broadcasting.connections.reverb.options.port' => 1, 'broadcasting.connections.reverb.options.host' => '127.0.0.1']);
    app('Illuminate\Broadcasting\BroadcastManager')->purge('reverb');
    [$game, [$host]] = startedGame(2, n: 1);
    expect($this->live->answer($game, playerOf($game, $host), 0, 1, 100))->toBe('ok');
});

it('offers the host a live game on the pack page, and children only on Learning packs', function () {
    $bible = livePack('bible');
    $learning = livePack('learning');
    $adult = Person::factory()->create();
    $child = Person::factory()->child($adult)->create();

    $this->actingAs($adult)->get("/packs/{$bible->id}")->assertSee(__('live.host'));
    $this->actingAs($child)->get("/packs/{$learning->id}")->assertSee(__('live.host'));
    $this->actingAs($child)->get("/packs/{$bible->id}")->assertDontSee('id="host-live"', false)->assertSee(__('live.host_child_only_learning'));
});

it('lets the host play again from the podium, and offers the players the new code', function () {
    [$game, [$host, $adult]] = startedGame(2, n: 1);
    advanceClock(15_000);
    $this->live->tick($game);
    $this->live->advance($game, $game->version);
    $this->live->advance($game->refresh(), $game->version);
    expect($game->refresh()->state)->toBe('finished');

    $this->actingAs($adult)->post('/live', ['pack' => $game->pack_id, 'again' => $game->id]);
    expect(Cache::get("live.{$game->id}.again"))->toBeNull(); // only the host offers it

    $response = $this->actingAs($host)->post('/live', ['pack' => $game->pack_id, 'again' => $game->id]);
    $new = LiveGame::query()->where('host_id', $host->id)->latest('id')->first();
    $response->assertRedirect("/live/{$new->code}");
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('again', $new->code);
});
