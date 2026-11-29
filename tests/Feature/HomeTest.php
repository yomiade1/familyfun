<?php

use App\Http\Controllers\ShellController;
use App\Live\LiveGames;
use App\Models\Home;
use App\Models\LiveGame;
use App\Models\Pack;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

/*
 * Milestone 7: Home, the family's front room. Greeting, join box, globe,
 * next game night (tests/Feature/GameNightsTest.php), "around the family",
 * family moments and a row of quizzes to start.
 */

beforeEach(function () {
    // 20:00 UTC: 9 pm in Lagos, 8 pm in London, 3 pm in New York, noon in Vancouver, 7 am in Tokyo.
    Carbon::setTestNow(Carbon::parse('2026-12-05 20:00', 'UTC'));
    $this->steward = completeSetup(['timezone' => 'Africa/Lagos']);
});

afterEach(fn () => Carbon::setTestNow());

function homePack(string $title, string $shelf = 'learning', array $overrides = []): Pack
{
    $pack = Pack::query()->create($overrides + [
        'title' => $title, 'shelf' => $shelf, 'cover' => '🧭', 'seconds' => 15, 'status' => Pack::APPROVED,
        'origin' => 'family', 'review_state' => 'unreviewed', 'approved_at' => now(),
    ]);
    foreach (range(1, 2) as $i) {
        $pack->questions()->create(['text' => "Q$i?", 'answers' => ['A', 'B'], 'correct' => 0, 'sort_order' => $i,
            'ref_scripture' => $shelf === 'bible' ? 'Genesis 1:1' : null]);
    }

    return $pack;
}

it('shows everyone else around the family with their local time and part of the day', function () {
    $tokyo = Home::factory()->create(['name' => 'Tokyo flat', 'city' => 'Tokyo', 'timezone' => 'Asia/Tokyo', 'sort_order' => 2]);
    $ny = Home::factory()->create(['name' => 'NY house', 'city' => 'New York', 'timezone' => 'America/New_York', 'sort_order' => 1]);
    $lagos = Home::factory()->create(['name' => 'Lagos house', 'city' => 'Lagos', 'timezone' => 'Africa/Lagos', 'sort_order' => 0]);
    Person::factory()->create(['name' => 'Kemi', 'home_id' => $ny->id]);
    Person::factory()->create(['name' => 'Taro', 'home_id' => $tokyo->id]);
    Person::factory()->create(['name' => 'Tunde', 'home_id' => $lagos->id]);
    Person::factory()->create(['name' => 'Gone', 'home_id' => $lagos->id, 'active' => false]);

    $html = $this->actingAs($this->steward)->get('/home')->assertOk()->getContent();
    preg_match('#<ul class="row-scroll" id="around"[^>]*>(.*?)</ul>#s', $html, $m);
    $around = preg_replace('/\s+/', ' ', preg_replace('/<[^>]+>/', ' ', $m[1]));

    // In home order; the steward has no home, so is not in their own list; inactive people are left out.
    expect($around)->toContain('Tunde Lagos · 9:00 PM 🌙 evening')
        ->toContain('Kemi New York · 3:00 PM ☀️ daytime')
        ->toContain('Taro Tokyo · 5:00 AM 💤 night')
        ->not->toContain('Gone')->not->toContain('Auntie Ada');
    expect(strpos($around, 'Tunde'))->toBeLessThan(strpos($around, 'Kemi'))
        ->and(strpos($around, 'Kemi'))->toBeLessThan(strpos($around, 'Taro'));
    // Two of the three are awake, in two places.
    expect($html)->toContain('2 relatives are awake in 2 places right now.');
    // The night owl is shown as away.
    expect($html)->toMatch('#<li class="card who\s+away\s*" data-tz="Asia/Tokyo">#');
    // The globe names every home's city.
    expect($html)->toContain('aria-label="A globe showing where the family lives: Lagos, New York, Tokyo"');
});

it('splits the day as the prototype does', function (int $hour, string $part) {
    expect(ShellController::partOfDay($hour))->toBe($part);
})->with([[5, 'night'], [6, 'day'], [18, 'day'], [19, 'evening'], [22, 'evening'], [23, 'night'], [0, 'night']]);

it('greets a person by the time of day in their own home', function () {
    $tokyo = Home::factory()->create(['city' => 'Tokyo', 'timezone' => 'Asia/Tokyo']);
    $taro = Person::factory()->create(['name' => 'Taro', 'home_id' => $tokyo->id]);

    $this->actingAs($taro)->get('/home')->assertSee('Good morning, Taro');
    $this->actingAs($this->steward)->get('/home')->assertSee('Good evening, Auntie Ada');
});

it('says so when nobody else is here, and when there are no homes', function () {
    $this->actingAs($this->steward)->get('/home')->assertOk()
        ->assertSee('You are the first one here.')
        ->assertSee('Nobody else is here yet.')
        ->assertSee('aria-label="A globe. No homes have been added yet."', false)
        ->assertSee('No game night is planned yet. Plan one and everyone sees it in their own time.')
        ->assertSee('Nothing yet. Wins and new quizzes will show here.');
});

it('builds family moments from real wins and new family quizzes', function () {
    $live = app(LiveGames::class);
    $kemi = Person::factory()->create(['name' => 'Kemi', 'avatar' => 'fox']);
    $quiz = homePack('Rivers of Africa', overrides: ['author_id' => $kemi->id, 'approved_at' => now()->subHours(3)]);
    homePack('Starter pack', overrides: ['origin' => 'starter', 'starter' => true]);
    homePack('Flagged pack', overrides: ['review_state' => Pack::FLAGGED]);
    homePack('Old pack', overrides: ['approved_at' => now()->subDays(40)]);

    // A game played to the end by two: Kemi won.
    $game = $live->host($this->steward, $quiz);
    $live->join($game, $kemi);
    $game->update(['state' => LiveGame::FINISHED, 'finished_at' => now()->subHour(), 'question_index' => count($game->question_ids) - 1]);
    $game->players()->where('person_id', $kemi->id)->update(['score' => 1450]);
    $game->players()->where('person_id', $this->steward->id)->update(['score' => 900]);
    // One that ended in the lobby, and one played alone: no win.
    $live->host($this->steward, $quiz)->update(['state' => LiveGame::FINISHED, 'finished_at' => now()]);
    $alone = $live->host($kemi, $quiz);
    $alone->update(['state' => LiveGame::FINISHED, 'finished_at' => now(), 'question_index' => 1]);
    $alone->players()->update(['score' => 800]);

    $html = $this->actingAs($this->steward)->get('/home')->getContent();
    preg_match('#<ul class="feed">(.*?)</ul>#s', $html, $m);
    $feed = preg_replace('/\s+/', ' ', html_entity_decode(preg_replace('/<[^>]+>/', ' ', $m[1] ?? '')));
    expect($feed)->toContain('Kemi won Rivers of Africa with 1,450 points 1 hour ago')
        ->toContain('Kemi made a new quiz: “Rivers of Africa” 3 hours ago')
        ->not->toContain('Starter pack')->not->toContain('Flagged pack')->not->toContain('Old pack');
    expect(substr_count($feed, ' won '))->toBe(1);
    // Newest first.
    expect(strpos($feed, 'won'))->toBeLessThan(strpos($feed, 'made a new quiz'));
});

it('offers a row of quizzes to start live, and a child only Learning ones', function () {
    homePack('Number fun');
    homePack('Bible heroes', 'bible');
    homePack('Draft', overrides: ['status' => 'draft']);
    $child = Person::factory()->child($this->steward)->create();

    $html = $this->actingAs($this->steward)->get('/home')->getContent();
    expect($html)->toContain('Number fun')->toContain('Bible heroes')->not->toContain('>Draft<')
        ->toContain('aria-label="Host Number fun live"')->toContain('action="/live"');

    $row = fn (string $html) => preg_match('#<ul class="grid packs start-row">(.*?)</ul>#s', $html, $m) ? $m[1] : '';
    expect($row($html))->toContain('Bible heroes');
    expect($row($this->actingAs($child)->get('/home')->getContent()))->toContain('Number fun')->not->toContain('Bible heroes');

    // Host live from Home opens the lobby.
    $pack = Pack::query()->where('title', 'Number fun')->sole();
    $this->actingAs($this->steward)->post('/live', ['pack' => $pack->id])->assertRedirect();
    expect(LiveGame::query()->where('pack_id', $pack->id)->count())->toBe(1);
});

it('shows at most four quizzes to start', function () {
    foreach (range(1, 6) as $i) {
        homePack("Pack $i");
    }
    $html = $this->actingAs($this->steward)->get('/home')->getContent();
    expect(substr_count($html, 'class="host-form"'))->toBe(4);
});
