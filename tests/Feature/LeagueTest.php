<?php

use App\Http\Middleware\SignedInHint;
use App\Live\LiveGames;
use App\Models\Badge;
use App\Models\Game;
use App\Models\GameNight;
use App\Models\Home;
use App\Models\LiveGame;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Score;
use App\Support\Badges;
use App\Support\League;
use App\Support\Settings;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\GameSeeder;
use Database\Seeders\SermonSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/*
 * Milestone 8: scores, the league, houses and badges. The clock is fixed:
 * 5 December 2026, 18:00 UTC, which is 19:00 in Lagos (the family's time
 * zone in these tests).
 */

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-05 18:00:00', 'UTC'));
    $this->steward = completeSetup();
    $this->seed([BadgeSeeder::class, GameSeeder::class]);
    $this->live = app(LiveGames::class);
    $this->league = app(League::class);
});

afterEach(fn () => Carbon::setTestNow());

/** A published pack of `$n` questions; the right answer is always the second (1). */
function leaguePack(string $shelf = 'learning', int $n = 3, ?Person $author = null): Pack
{
    $pack = Pack::query()->create([
        'title' => 'Rivers', 'shelf' => $shelf, 'cover' => '🌊', 'seconds' => 10, 'status' => Pack::APPROVED,
        'origin' => $author ? 'family' : 'starter', 'review_state' => 'unreviewed', 'author_id' => $author?->id, 'approved_at' => now(),
    ]);
    for ($i = 0; $i < $n; $i++) {
        $pack->questions()->create([
            'text' => "River question $i?", 'answers' => ['Wrong', 'Right', 'No', 'Never'], 'correct' => 1, 'sort_order' => $i,
            'ref_scripture' => $shelf === 'bible' ? 'Genesis 2:10' : null,
        ]);
    }

    return $pack;
}

/**
 * Plays a live game to the end. `$answers` is one list per question, one
 * entry per person in `$people` (the first is the host): true right, false
 * wrong, null no answer.
 *
 * @param  list<Person>  $people
 * @param  list<list<bool|null>>  $answers
 */
function playLive(array $people, array $answers, string $shelf = 'learning', array $game = []): LiveGame
{
    $live = app(LiveGames::class);
    $g = $live->host($people[0], leaguePack($shelf, count($answers)));
    if ($game) {
        $g->forceFill($game)->save();
    }
    foreach (array_slice($people, 1) as $p) {
        $live->join($g, $p);
    }
    expect($live->start($g->refresh()))->toBeTrue();

    foreach ($answers as $q => $row) {
        $g->refresh();
        Carbon::setTestNow(Carbon::createFromTimestampMs($g->started_at_ms)->addSecond());
        foreach ($row as $k => $right) {
            if ($right !== null) {
                $player = $g->players()->where('person_id', $people[$k]->id)->firstOrFail();
                expect($live->answer($g->refresh(), $player, $q, $right ? 1 : 0, 1000))->toBe('ok');
            }
        }
        Carbon::setTestNow(now()->addSeconds(11));
        $live->tick($g->refresh());
        for ($step = 0; $step < 4; $step++) {
            $g->refresh();
            if ($g->isFinished() || ($g->state === LiveGame::QUESTION && $g->question_index === $q + 1)) {
                break;
            }
            $live->advance($g, $g->version);
        }
    }
    expect($g->refresh()->isFinished())->toBeTrue();

    return $g;
}

/** @return list<string> the keys of the badges this person has */
function badgesOf(Person $person): array
{
    return $person->badges()->orderBy('key')->pluck('key')->all();
}

function classicScore(Person $person, string $slug = 'ark', ?Carbon $at = null): Score
{
    return Score::query()->create(['person_id' => $person->id, 'source' => Score::CLASSIC, 'game_id' => Game::query()->where('slug', $slug)->value('id'),
        'points' => League::CLASSIC_POINTS, 'played_at' => ($at ?? now())->copy()->utc()]);
}

// ---- Live games and the league -------------------------------------------------

it('updates the league for every player when a live game is played to the end', function () {
    $lagos = Home::factory()->create(['name' => 'The Lagos house']);
    $adult = Person::factory()->create(['name' => 'Kemi', 'home_id' => $lagos->id]);
    $child = Person::factory()->create(['name' => 'Eli', 'role' => Person::CHILD, 'guardian_id' => $adult->id, 'home_id' => $lagos->id]);
    $people = [$this->steward, $adult, $child];

    $game = playLive($people, [[true, false, true], [true, true, null]]);

    $scores = Score::query()->where('live_game_id', $game->id)->get()->keyBy('person_id');
    expect($scores)->toHaveCount(3);
    foreach ($people as $p) {
        $quiz = $game->players()->where('person_id', $p->id)->value('score');
        expect($scores[$p->id]->points)->toBe(League::LIVE_BASE + (int) round($quiz / 40))
            ->and($scores[$p->id]->quiz_score)->toBe($quiz)
            ->and($scores[$p->id]->source)->toBe('live')
            ->and($scores[$p->id]->pack_id)->toBe($game->pack_id);
    }

    // Every player sees everyone's points on the League.
    foreach ($people as $viewer) {
        $html = $this->actingAs($viewer)->get('/league')->assertOk()->getContent();
        foreach ($people as $p) {
            expect($html)->toContain(e($p->name))->toContain(number_format($scores[$p->id]->points));
        }
    }

    // A game is counted once, however often it is asked.
    $this->league->recordLive($game);
    expect(Score::query()->where('live_game_id', $game->id)->count())->toBe(3);
});

it('gives league points only to players who answered, and none for a game whose code expired', function () {
    $quiet = Person::factory()->create();
    $game = playLive([$this->steward, $quiet], [[true, null], [true, null]]);
    expect(Score::query()->where('live_game_id', $game->id)->pluck('person_id')->all())->toBe([$this->steward->id]);

    // Started, answered, then abandoned until the code ran out.
    $other = Person::factory()->create();
    $g = $this->live->host($this->steward, leaguePack());
    $this->live->join($g, $other);
    $this->live->start($g->refresh());
    Carbon::setTestNow(Carbon::createFromTimestampMs($g->refresh()->started_at_ms)->addSecond());
    $this->live->answer($g, $g->players()->where('person_id', $other->id)->first(), 0, 1, 1000);
    Carbon::setTestNow(now()->addHours(3));
    $this->live->tickAll();
    expect($g->refresh()->isFinished())->toBeTrue()
        ->and(Score::query()->where('live_game_id', $g->id)->exists())->toBeFalse();
});

it('works out live league points as on the prototype\'s podium', function () {
    expect(League::livePoints(0))->toBe(20)
        ->and(League::livePoints(19))->toBe(20)
        ->and(League::livePoints(20))->toBe(21)
        ->and(League::livePoints(3_200))->toBe(100)
        ->and(League::livePoints(12_990))->toBe(345);
});

it('shows the player the league points they earned on the podium, unless the league is hidden', function () {
    $home = Home::factory()->create(['name' => 'Grandma’s house']);
    $adult = Person::factory()->create(['home_id' => $home->id]);
    $game = playLive([$this->steward, $adult], [[true, true]]);
    $points = Score::query()->where('live_game_id', $game->id)->where('person_id', $adult->id)->value('points');

    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertOk()
        ->assertJsonPath('league.points', $points)->assertJsonPath('league.house', 'Grandma’s house');
    $this->actingAs($this->steward)->getJson("/live/{$game->code}/state")
        ->assertJsonPath('league.points', Score::query()->where('live_game_id', $game->id)->where('person_id', $this->steward->id)->value('points'))
        ->assertJsonPath('league.house', null);

    app(Settings::class)->set(['league_shown' => false]);
    $this->actingAs($adult)->getJson("/live/{$game->code}/state")->assertJsonPath('league', null);
});

// ---- Classic games -------------------------------------------------------------

it('records a classic game finished while signed in, once in five minutes', function () {
    $adult = Person::factory()->create();

    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark'])->assertOk()
        ->assertJson(['recorded' => true, 'points' => League::CLASSIC_POINTS]);
    $score = Score::query()->sole();
    expect($score->person_id)->toBe($adult->id)->and($score->source)->toBe('classic')
        ->and($score->game_id)->toBe(Game::query()->where('slug', 'ark')->value('id'));

    // The same game reported again straight away (a reload, a second tab) is not counted again.
    Carbon::setTestNow(now()->addMinutes(4));
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark'])->assertOk()->assertJson(['recorded' => false]);
    // Another game is.
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'connect4'])->assertJson(['recorded' => true]);
    Carbon::setTestNow(now()->addMinutes(2));
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark'])->assertJson(['recorded' => true]);
    expect(Score::query()->where('person_id', $adult->id)->sum('points'))->toBe(3 * League::CLASSIC_POINTS);
});

it('counts a classic game only for someone who may play it', function () {
    $adult = Person::factory()->create();
    $child = Person::factory()->create(['role' => Person::CHILD, 'guardian_id' => $adult->id, 'birth_year' => 2021]); // turns 5 in 2026

    Game::query()->where('slug', 'ark')->update(['published' => false]);
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark'])->assertJson(['recorded' => false]);
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'no-such-game'])->assertJson(['recorded' => false]);
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => ['ark']])->assertJson(['recorded' => false]);
    // Fermi questions are for 12 and up; Letter Hop for 3 and up.
    $this->actingAs($child)->postJson('/scores/classic', ['game' => 'fermi'])->assertJson(['recorded' => false]);
    $this->actingAs($child)->postJson('/scores/classic', ['game' => 'letter-hop'])->assertJson(['recorded' => true]);
    expect(Score::query()->count())->toBe(1);
});

it('takes no score from a signed-out browser', function () {
    $this->postJson('/scores/classic', ['game' => 'ark'])->assertUnauthorized();
    expect(Score::query()->count())->toBe(0);
});

it('tells the classic games whether someone is signed in, with a plain cookie that says only 1', function () {
    $adult = Person::factory()->create();

    $cookie = collect($this->actingAs($adult)->get('/home')->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === SignedInHint::COOKIE);
    expect($cookie)->not->toBeNull()->and($cookie->getValue())->toBe('1')->and($cookie->isHttpOnly())->toBeFalse()
        ->and($cookie->getExpiresTime())->toBeGreaterThan(time());

    auth()->logout();
    $gone = collect($this->withUnencryptedCookie(SignedInHint::COOKIE, '1')->get('/')->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === SignedInHint::COOKIE);
    expect($gone)->not->toBeNull()->and($gone->getExpiresTime())->toBeLessThan(time());
});

it('adds one line to every classic game, the shared script, just before the end of the page', function () {
    $pages = glob(public_path('classic/*.html'));
    $games = array_filter($pages, fn ($p) => ! preg_match('/(ages-|404)/', basename($p)));
    expect($games)->toHaveCount(31);
    foreach ($games as $page) {
        $html = file_get_contents($page);
        expect(substr_count($html, 'scores.js'))->toBe(1, basename($page))
            ->and($html)->toContain("<script src=\"scores.js\" defer></script>\n</body>");
    }
    foreach (array_diff($pages, $games) as $page) {
        expect(file_get_contents($page))->not->toContain('scores.js');
    }
    // The script only reports to the platform's own address, and only under /classic/.
    $js = file_get_contents(public_path('classic/scores.js'));
    expect($js)->toContain("fetch('/scores/classic'")->toContain('\\/classic\\/')->not->toMatch('#https?://#');
});

// ---- Seasons, players and houses ------------------------------------------------

it('runs seasons of three months in the family time zone, and keeps past seasons viewable', function () {
    $adult = Person::factory()->create(['name' => 'Kemi']);
    // 30 September 23:30 in Lagos is still the July season; 1 October 00:30 is the October one.
    classicScore($adult, 'ark', Carbon::parse('2026-09-30 23:30', 'Africa/Lagos'));
    classicScore($adult, 'connect4', Carbon::parse('2026-10-01 00:30', 'Africa/Lagos'));
    classicScore($adult, 'bible', Carbon::parse('2026-12-01 12:00', 'Africa/Lagos'));

    $now = $this->league->seasonAt();
    expect($now['key'])->toBe('2026-4')->and($now['label'])->toBe('October to December 2026')
        ->and($now['start']->toIso8601String())->toBe('2026-09-30T23:00:00+00:00')
        ->and(collect($this->league->seasons())->pluck('key')->all())->toBe(['2026-4', '2026-3']);

    $current = $this->actingAs($adult)->get('/league')->assertOk()
        ->assertSee('League · October to December 2026')->assertSee('A friendly family rivalry')
        ->assertSee('href="/league?season=2026-3"', false);
    expect(collect($this->league->players($now))->firstWhere('person.id', $adult->id)['points'])->toBe(40);
    $current->assertSeeInOrder(['Kemi (you)', '40']);

    $this->actingAs($adult)->get('/league?season=2026-3')->assertOk()
        ->assertSee('League · July to September 2026')->assertSee('A past season. The current one is October to December 2026.')
        ->assertSeeInOrder(['Kemi (you)', '20']);
    // A season that has not begun, or that is not a season, is not there.
    $this->actingAs($adult)->get('/league?season=2027-1')->assertNotFound();
    $this->actingAs($adult)->get('/league?season=2026-5')->assertNotFound();
    $this->actingAs($adult)->get('/league?season=soon')->assertNotFound();
});

it('ranks houses by their average, so a home of two can beat a home of six', function () {
    $big = Home::factory()->create(['name' => 'The big house', 'sort_order' => 1]);
    $small = Home::factory()->create(['name' => 'The small house', 'sort_order' => 2]);
    Home::factory()->create(['name' => 'Nobody lives here', 'sort_order' => 3]);
    $bigPeople = Person::factory()->count(6)->create(['home_id' => $big->id]);
    $smallPeople = Person::factory()->count(2)->create(['home_id' => $small->id]);
    // The big house scores 200 in all (more than the small house's 120), but averages 33.
    foreach ($bigPeople->take(5) as $p) {
        Score::query()->create(['person_id' => $p->id, 'source' => 'classic', 'points' => 40, 'played_at' => now()]);
    }
    foreach ($smallPeople as $p) {
        Score::query()->create(['person_id' => $p->id, 'source' => 'classic', 'points' => 60, 'played_at' => now()]);
    }

    $houses = $this->league->houses($this->league->players($this->league->seasonAt()));
    expect($houses->map(fn ($h) => [$h['home']->name, $h['points'], $h['people'], $h['rank']])->all())->toBe([
        ['The small house', 60, 2, 1],
        ['The big house', 33, 6, 2],
    ]);
    $this->actingAs($this->steward)->get('/league')->assertOk()
        ->assertSeeInOrder(['Houses', 'The small house', '2 players', '60', 'The big house', '6 players', '33']);
});

it('lists everyone in the family, highest first, with equal points sharing a place', function () {
    $a = Person::factory()->create(['name' => 'Ada']);
    $b = Person::factory()->create(['name' => 'Bola']);
    $gone = Person::factory()->create(['name' => 'Gone', 'active' => false]);
    foreach ([$a, $b, $gone] as $p) {
        classicScore($p);
    }

    $rows = $this->league->players($this->league->seasonAt());
    expect($rows->map(fn ($r) => [$r['person']->name, $r['points'], $r['rank']])->all())->toBe([
        ['Ada', 20, 1], ['Bola', 20, 1], ['Auntie Ada', 0, 3],
    ]);
    $this->actingAs($a)->get('/league')->assertSee('Ada (you)')->assertDontSee('Gone');
});

it('shows a friendly empty board before anyone has scored', function () {
    $this->actingAs($this->steward)->get('/league')->assertOk()
        ->assertSee('No points yet this season. Finish a game to get on the board.')
        ->assertSee('You have not earned a badge yet.')
        ->assertDontSee('?season=', false);
});

// ---- Badges ----------------------------------------------------------------------

it('seeds a starting set of at least eight badges, each with a name and a rule, without touching awards', function () {
    expect(Badge::query()->count())->toBe(count(Badges::DEFINITIONS))->toBeGreaterThanOrEqual(8);
    foreach (Badge::query()->get() as $badge) {
        expect(trans()->has("league.badges.{$badge->key}.name"))->toBeTrue($badge->key)
            ->and(trans()->has("league.badges.{$badge->key}.rule"))->toBeTrue($badge->key)
            ->and($badge->icon)->toBe(Badges::DEFINITIONS[$badge->key]);
    }
    app(Badges::class)->award($this->steward, 'maker');
    $this->seed(BadgeSeeder::class);
    expect(Badge::query()->count())->toBe(count(Badges::DEFINITIONS))
        ->and(badgesOf($this->steward))->toBe(['maker']);
});

it('gives First game for a first finished game, once', function () {
    $adult = Person::factory()->create();
    expect(badgesOf($adult))->toBe([]);
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark']);
    expect(badgesOf($adult))->toBe(['first_game']);
    expect(app(Badges::class)->award($adult, 'first_game'))->toBeFalse();
    expect(DB::table('badge_person')->where('person_id', $adult->id)->count())->toBe(1);
});

it('gives Keen player for ten finished games', function () {
    $adult = Person::factory()->create();
    $slugs = Game::query()->orderBy('sort_order')->limit(10)->pluck('slug');
    foreach ($slugs->take(9) as $slug) {
        $this->actingAs($adult)->postJson('/scores/classic', ['game' => $slug])->assertJson(['recorded' => true]);
    }
    expect(badgesOf($adult))->not->toContain('keen');
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => $slugs->last()]);
    expect(badgesOf($adult))->toContain('keen');
});

it('gives Champion to the top scorer of a live quiz with two or more players', function () {
    $adult = Person::factory()->create();
    playLive([$this->steward, $adult], [[false, true], [false, true]]);
    expect(badgesOf($adult))->toContain('champion')->and(badgesOf($this->steward))->not->toContain('champion');

    // Nobody wins when nobody scores.
    $other = Person::factory()->create();
    playLive([$this->steward, $other], [[false, false]]);
    expect(badgesOf($other))->not->toContain('champion')->and(badgesOf($this->steward))->not->toContain('champion');
});

it('gives On fire for five right in a row in a live quiz, and not when the run is broken', function () {
    $adult = Person::factory()->create();
    // Five right, but broken by a wrong answer and by not answering.
    playLive([$this->steward, $adult], [[true, true], [true, true], [true, false], [true, true], [false, null], [true, true], [true, true]]);
    expect(badgesOf($adult))->not->toContain('on_fire')->and(badgesOf($this->steward))->not->toContain('on_fire');

    playLive([$this->steward, $adult], [[true, false], [true, true], [true, true], [true, true], [true, true], [false, true]]);
    expect(badgesOf($adult))->toContain('on_fire')->and(badgesOf($this->steward))->toContain('on_fire');
});

it('gives Perfect round for every answer right in a live quiz of five or more questions', function () {
    $adult = Person::factory()->create();
    playLive([$this->steward, $adult], array_fill(0, 4, [true, true]));
    expect(badgesOf($adult))->not->toContain('perfect');

    playLive([$this->steward, $adult], [[true, true], [true, true], [true, true], [true, true], [true, false]]);
    expect(badgesOf($this->steward))->toContain('perfect')->and(badgesOf($adult))->not->toContain('perfect');
});

it('gives Globetrotter for a live quiz with people from five homes', function () {
    $people = [$this->steward];
    foreach (range(1, 4) as $i) {
        $people[] = Person::factory()->create(['home_id' => Home::factory()->create()->id]);
    }
    // Four homes (the steward has none): not yet.
    playLive($people, [array_fill(0, 5, true)]);
    expect(badgesOf($people[1]))->not->toContain('globetrotter');

    $this->steward->update(['home_id' => Home::factory()->create()->id]);
    playLive($people, [array_fill(0, 5, true)]);
    foreach ($people as $p) {
        expect(badgesOf($p->refresh()))->toContain('globetrotter');
    }
});

it('gives Game night for a live quiz opened for a family game night', function () {
    $adult = Person::factory()->create();
    playLive([$this->steward, $adult], [[true, true]]);
    expect(badgesOf($adult))->not->toContain('game_night');

    $night = GameNight::query()->create(['title' => 'Friday quiz', 'starts_at' => now(), 'timezone' => 'Africa/Lagos', 'created_by' => $this->steward->id]);
    playLive([$this->steward, $adult], [[true, true]], game: ['game_night_id' => $night->id]);
    expect(badgesOf($adult))->toContain('game_night');
});

it('gives Night owl and Early bird by the player\'s own time, not the family\'s', function () {
    $vancouver = Home::factory()->create(['timezone' => 'America/Vancouver']);
    $lagos = Person::factory()->create();
    $far = Person::factory()->create(['home_id' => $vancouver->id]);

    // 05:30 UTC: 06:30 in Lagos (early), 21:30 in Vancouver (night).
    Carbon::setTestNow(Carbon::parse('2026-12-06 05:30', 'UTC'));
    $this->actingAs($lagos)->postJson('/scores/classic', ['game' => 'ark']);
    $this->actingAs($far)->postJson('/scores/classic', ['game' => 'ark']);
    expect(badgesOf($lagos))->toBe(['early_bird', 'first_game'])
        ->and(badgesOf($far))->toBe(['first_game', 'night_owl']);

    // The edges: 4:00 is not night any more, 7:00 not early; 3:59 and 6:59 are.
    $p = Person::factory()->create();
    foreach (['04:00' => [], '07:00' => [], '20:59' => []] as $time => $expected) {
        classicScore($p, 'ark', Carbon::parse("2026-12-07 $time", 'Africa/Lagos'));
        app(Badges::class)->afterScore(Score::query()->latest('id')->first());
    }
    expect(badgesOf($p))->toBe(['first_game']);
    app(Badges::class)->afterScore(classicScore($p, 'ark', Carbon::parse('2026-12-08 03:59', 'Africa/Lagos')));
    app(Badges::class)->afterScore(classicScore($p, 'ark', Carbon::parse('2026-12-08 06:59', 'Africa/Lagos')));
    expect(badgesOf($p))->toBe(['early_bird', 'first_game', 'night_owl']);
});

it('gives Explorer for games from all three shelves', function () {
    $adult = Person::factory()->create();
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark']);          // the Bible shelf
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'letter-hop']);   // Learning
    expect(badgesOf($adult))->not->toContain('explorer');

    $this->seed(SermonSeeder::class);
    $message = leaguePack('message', 1);
    $message->questions()->update(['sermon_id' => DB::table('sermons')->value('id'), 'ref_paragraph' => 1]);
    $live = app(LiveGames::class);
    $g = $live->host($this->steward, $message);
    $live->join($g, $adult);
    $live->start($g->refresh());
    Carbon::setTestNow(Carbon::createFromTimestampMs($g->refresh()->started_at_ms)->addSecond());
    $live->answer($g, $g->players()->where('person_id', $adult->id)->first(), 0, 1, 1000);
    Carbon::setTestNow(now()->addSeconds(11));
    $live->tick($g->refresh());
    $live->advance($g->refresh(), $g->version);
    $live->advance($g->refresh(), $g->version);
    expect($g->refresh()->isFinished())->toBeTrue();

    expect(badgesOf($adult))->toContain('explorer');
});

it('gives Maker when a quiz written in the Studio is published, and a child\'s only once approved', function () {
    $adult = Person::factory()->create();
    $child = Person::factory()->create(['role' => Person::CHILD, 'guardian_id' => $adult->id]);
    $form = fn (string $title) => ['title' => $title, 'shelf' => 'learning', 'cover' => '🌍', 'seconds' => 20, 'description' => '',
        'questions' => [['text' => 'What is the capital of Ghana?', 'answers' => ['Accra', 'Kumasi'], 'correct' => 0]]];

    $this->actingAs($adult)->post('/studio');
    $pack = Pack::query()->where('author_id', $adult->id)->latest('id')->firstOrFail();
    expect(badgesOf($adult))->toBe([]);   // a draft is not a quiz the family can play
    $this->actingAs($adult)->put("/studio/{$pack->id}", $form('Capitals'))->assertRedirect();
    expect($pack->refresh()->status)->toBe(Pack::APPROVED)->and(badgesOf($adult))->toBe(['maker']);

    $this->actingAs($child)->post('/studio');
    $childPack = Pack::query()->where('author_id', $child->id)->latest('id')->firstOrFail();
    $this->actingAs($child)->put("/studio/{$childPack->id}", $form('My capitals'));
    expect($childPack->refresh()->status)->toBe(Pack::PENDING)->and(badgesOf($child))->toBe([]);
    $this->actingAs($adult)->post("/studio/{$childPack->id}/approve");
    expect(badgesOf($child))->toBe(['maker']);
});

it('shows each person their badges, earned and still locked', function () {
    $adult = Person::factory()->create();
    app(Badges::class)->award($adult, 'champion');

    $html = $this->actingAs($adult)->get('/league')->assertOk()
        ->assertSee('You have earned one of '.count(Badges::DEFINITIONS).' badges.')
        ->assertSee('Won a live quiz with two or more players')
        ->assertSee('Locked: Finished your first game')
        ->getContent();
    expect($html)->toMatch('#<li class="card " data-badge="champion">#')
        ->toMatch('#<li class="card locked" data-badge="first_game">#');
    // Someone else's badges are their own.
    $this->actingAs($this->steward)->get('/league')->assertSee('You have not earned a badge yet.');
});

// ---- Home, and hiding the league ----------------------------------------------------

it('tells the family about new badges on Home', function () {
    $adult = Person::factory()->create(['name' => 'Eli']);
    app(Badges::class)->award($adult, 'early_bird');

    $this->actingAs($this->steward)->get('/home')->assertOk()->assertSee('Eli earned the Early bird badge');
    // Old news drops off after 30 days.
    Carbon::setTestNow(now()->addDays(31));
    $this->actingAs($this->steward)->get('/home')->assertDontSee('Eli earned the Early bird badge');
});

it('lets a steward hide the league from the menu, Home and its address, and bring it back', function () {
    $adult = Person::factory()->create(['name' => 'Eli']);
    app(Badges::class)->award($adult, 'early_bird');
    $this->actingAs($this->steward)->get('/home')->assertSee('href="/league"', false)->assertSee('Eli earned the Early bird badge');

    app(Settings::class)->set(['league_shown' => false]);
    foreach ([$this->steward, $adult] as $viewer) {
        $this->actingAs($viewer)->get('/home')->assertOk()
            ->assertDontSee('href="/league"', false)->assertDontSee('League')->assertDontSee('earned the Early bird badge');
        $this->actingAs($viewer)->get('/play')->assertOk()->assertDontSee('href="/league"', false);
        $this->actingAs($viewer)->get('/league')->assertNotFound();
    }
    // Scores are still kept while it is hidden.
    $this->actingAs($adult)->postJson('/scores/classic', ['game' => 'ark'])->assertJson(['recorded' => true]);

    app(Settings::class)->set(['league_shown' => true]);
    $this->actingAs($adult)->get('/league')->assertOk()->assertSeeInOrder(['Eli (you)', '20']);
});

it('is on by default, with a switch on the steward Settings page', function () {
    expect(app(Settings::class)->leagueShown())->toBeTrue();

    Livewire\Livewire::actingAs($this->steward)->test(App\Filament\Pages\Settings::class)
        ->assertSet('data.league_shown', true)
        ->set('data.league_shown', false)
        ->call('save')
        ->assertHasNoErrors();
    expect(app(Settings::class)->leagueShown())->toBeFalse();
});
