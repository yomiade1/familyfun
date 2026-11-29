<?php

/*
 * Milestone 11: new Bible and Message games. Six games made for the
 * platform, each a page of its own registered in the game library, played
 * from items that are reviewed and flagged one by one, with a steward screen
 * to add, correct and remove them.
 */

use App\Filament\Resources\GameItems\GameItemResource;
use App\Models\Game;
use App\Models\GameItem;
use App\Models\Person;
use App\Models\Score;
use App\Models\Sermon;
use App\Models\SermonParagraph;
use App\Support\GameItems;
use App\Support\Scripture;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlatformGameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;

uses(RefreshDatabase::class);

afterEach(fn () => SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false);

const MADE_GAMES = ['finish-the-quote', 'which-sermon', 'where-preached', 'sermon-timeline', 'verse-builder', 'bible-journeys'];

beforeEach(function () {
    $this->steward = completeSetup();
    $this->seed(DatabaseSeeder::class);
    $this->adult = Person::factory()->create(['name' => 'Uncle Tobi']);
});

/** The page's own data: what the game plays with. */
function gamePage($test, Person $person, string $slug): array
{
    $html = $test->actingAs($person)->get("/games/$slug")->assertOk()->getContent();
    preg_match('#<script type="application/json" id="game-data">(.*?)</script>#s', $html, $m);

    return json_decode($m[1], true);
}

function itemOf(string $slug): GameItem
{
    return GameItem::query()->whereHas('game', fn ($q) => $q->where('slug', $slug))->orderBy('id')->firstOrFail();
}

// The games and their starter items -------------------------------------------

it('registers the six games on their shelves, each a page of its own, opened in the Play frame', function () {
    foreach (MADE_GAMES as $slug) {
        $game = Game::query()->where('slug', $slug)->sole();
        expect($game->shelf)->toBe(GameItems::KINDS[$slug])
            ->and($game->type)->toBe('classic')
            ->and($game->path)->toBe("games/$slug")
            ->and($game->published)->toBeTrue();
        $this->actingAs($this->adult)->get("/play/$slug")->assertOk()
            ->assertSee('<iframe id="game" src="/games/'.$slug.'"', false);
        $this->actingAs($this->adult)->get('/play')->assertSee('<a href="/play/'.$slug.'">', false);
    }
    $this->get('/games/no-such-game')->assertNotFound();
});

it('seeds at least 40 items for every game, live and not yet reviewed, safely on every start', function () {
    foreach (MADE_GAMES as $slug) {
        $count = GameItem::query()->whereHas('game', fn ($q) => $q->where('slug', $slug))->count();
        expect($count, $slug)->toBeGreaterThanOrEqual(40)
            ->and($count)->toBe(count(require database_path("data/game-items/$slug.php")));
    }
    expect(GameItem::query()->where('origin', 'starter')->where('review_state', 'unreviewed')->count())->toBe(GameItem::query()->count());

    // Again: nothing doubled, a steward's changes kept, a removed item stays removed.
    $removed = itemOf('verse-builder');
    $removed->delete();
    $game = Game::query()->where('slug', 'which-sermon')->sole();
    $game->update(['min_age' => 12, 'description' => 'Changed.']);
    $before = GameItem::withTrashed()->count();
    $this->seed(PlatformGameSeeder::class);
    expect(GameItem::withTrashed()->count())->toBe($before)
        ->and(GameItem::query()->find($removed->id))->toBeNull()
        ->and($game->fresh()->min_age)->toBe(12)->and($game->fresh()->description)->toBe('Changed.');
});

it('grounds every Message item in the catalogue, and every quote in its paragraph', function () {
    $items = GameItem::query()->with('game', 'sermon')->get();
    foreach ($items as $item) {
        $kind = $item->kind();
        if (GameItems::KINDS[$kind] === 'message') {
            expect($item->sermon, $item->starter_key)->not->toBeNull()->and($item->ref_scripture)->toBeNull();
        } else {
            expect(Scripture::normalise($item->ref_scripture), $item->starter_key)->toBe($item->ref_scripture)->and($item->sermon_id)->toBeNull();
        }
        if (in_array($kind, GameItems::QUOTED, true)) {
            expect($item->ref_paragraph)->toBeGreaterThan(0)->and($item->quote)->not->toBeEmpty();
        }
        if ($kind === 'finish-the-quote') {
            expect(GameItems::wordCount($item->quote, $item->data['answer']), $item->starter_key)->toBe(1);
        }
        if ($kind === 'which-sermon') {
            // Answerable from the quote alone: the sermon names its subject.
            expect(mb_strtolower($item->quote), $item->starter_key)->toContain(mb_strtolower(rtrim($item->sermon->title, '?')));
        }
    }
    // Spread across sermons and years.
    $quoted = $items->filter(fn ($i) => $i->quote !== null);
    expect($quoted->pluck('sermon_id')->unique()->count())->toBeGreaterThanOrEqual(20)
        ->and($quoted->map(fn ($i) => substr($i->sermon->code, 0, 2))->unique()->count())->toBeGreaterThanOrEqual(10);
});

it('lists every Message item in docs/CONTENT-REVIEW.md with its sermon, paragraph and answer', function () {
    $review = file_get_contents(base_path('docs/CONTENT-REVIEW.md'));
    foreach (['finish-the-quote', 'which-sermon', 'where-preached', 'sermon-timeline'] as $slug) {
        foreach (require database_path("data/game-items/$slug.php") as $entry) {
            expect($review, $entry['key'])->toContain('| '.$entry['key'].' | '.$entry['sermon'].' |');
        }
    }
});

it('refuses to seed an item that breaks the content rules', function () {
    $game = Game::query()->where('slug', 'finish-the-quote')->sole();
    $items = app(GameItems::class);
    expect(fn () => $items->seedStarter($game, ['key' => 'bad-1', 'sermon' => '48-0302', 'paragraph' => 38, 'quote' => null, 'answer' => 'cap', 'wrong' => ['a', 'b', 'c']], 0))
        ->toThrow(RuntimeException::class);
    expect(fn () => $items->seedStarter($game, ['key' => 'bad-2', 'sermon' => '99-9999', 'paragraph' => 1, 'quote' => 'Hello there.', 'answer' => 'there', 'wrong' => ['a', 'b', 'c']], 0))
        ->toThrow(RuntimeException::class);
    $verse = Game::query()->where('slug', 'verse-builder')->sole();
    expect(fn () => $items->seedStarter($verse, ['key' => 'bad-3', 'scripture' => 'Hezekiah 1:1', 'text' => 'Not a verse at all.'], 0))
        ->toThrow(RuntimeException::class);
});

// Playing -------------------------------------------------------------------

it('gives each game its whole page, with every word and item inside it, to play with no connection', function () {
    foreach (MADE_GAMES as $slug) {
        $html = $this->actingAs($this->adult)->get("/games/$slug")->assertOk()
            ->assertSee('/classic/family.css', false)
            ->assertSee('href="/play"', false)
            ->assertDontSee('https://', false)
            ->getContent();
        $data = gamePage($this, $this->adult, $slug);
        expect($data['slug'])->toBe($slug)
            ->and($data['items'])->toHaveCount(GameItem::query()->whereHas('game', fn ($q) => $q->where('slug', $slug))->count())
            ->and($data['strings']['game']['prompt'] ?? $data['strings']['game']['stop_of'])->not->toBeEmpty()
            ->and($data['canFlag'])->toBeTrue();
        // Only the page script and the stylesheets are fetched: nothing else, and nothing from other hosts.
        preg_match_all('/(?:src|href)="([^"#]+)"/', $html, $m);
        foreach ($m[1] as $url) {
            expect($url, $slug)->toStartWith('/');
        }
    }
    $this->post('/sign-out');
    auth()->logout();
    $this->get('/games/verse-builder')->assertRedirect('/');
});

it('shows every catalogue-only game\'s titles, dates and places exactly as the sermon record has them', function () {
    $catalogue = collect(json_decode(file_get_contents(database_path('data/sermon-library/catalogue.json')), true))->keyBy('code');
    $check = function (array $facts) use ($catalogue) {
        $sermon = Sermon::query()->where('code', $facts['code'])->sole();
        expect($facts['title'])->toBe($sermon->title)->toBe($catalogue[$facts['code']]['title'])
            ->and($facts['date'])->toBe($sermon->date_text)->toBe($catalogue[$facts['code']]['date'])
            ->and($facts['place'])->toBe($sermon->location)->toBe($catalogue[$facts['code']]['location'])
            ->and($facts['building'])->toBe($sermon->building)
            ->and($facts['day'])->toBe(Sermon::dateFromCode($sermon->code));
    };

    $where = gamePage($this, $this->adult, 'where-preached')['items'];
    expect(count($where))->toBeGreaterThanOrEqual(40);
    foreach ($where as $item) {
        $check($item['sermon']);
        expect($item['choices'][0])->toBe($item['sermon']['place'])
            ->and(array_unique($item['choices']))->toHaveCount(4);
        // Every place offered is where a sermon in the catalogue was preached.
        foreach ($item['choices'] as $place) {
            expect(Sermon::query()->where('location', $place)->exists(), $place)->toBeTrue();
        }
    }

    $timeline = gamePage($this, $this->adult, 'sermon-timeline')['items'];
    expect(count($timeline))->toBeGreaterThanOrEqual(40)
        ->and(collect($timeline)->pluck('sermon.day')->unique()->count())->toBe(count($timeline));
    foreach ($timeline as $item) {
        $check($item['sermon']);
    }

    foreach (gamePage($this, $this->adult, 'which-sermon')['items'] as $item) {
        $check($item['sermon']);
        foreach ($item['choices'] as $choice) {
            $check($choice);
        }
        expect($item['choices'][0]['code'])->toBe($item['sermon']['code'])
            ->and(collect($item['choices'])->pluck('title')->unique())->toHaveCount(4);
    }
    foreach (gamePage($this, $this->adult, 'finish-the-quote')['items'] as $item) {
        $check($item['sermon']);
        expect($item['choices'][0])->toBe($item['answer'])->and(array_unique($item['choices']))->toHaveCount(4);
    }
});

it('keeps a child to the games for their age, and never lets a child flag', function () {
    $this->travelTo(now()->setDate(2026, 6, 1));
    $young = Person::factory()->child($this->adult)->create(['birth_year' => 2019]); // 7
    $this->actingAs($young)->get('/games/finish-the-quote')->assertNotFound();
    $this->actingAs($young)->get('/games/verse-builder')->assertNotFound();

    $older = Person::factory()->child($this->adult)->create(['birth_year' => 2014]); // 12
    $data = gamePage($this, $older, 'finish-the-quote');
    expect($data['canFlag'])->toBeFalse();
    $this->actingAs($older)->get('/games/finish-the-quote')->assertDontSee('id="flag-form"', false);
    $this->actingAs($older)->postJson('/games/items/'.itemOf('finish-the-quote')->id.'/flag', ['reason' => 'I think it is wrong'])->assertForbidden();
});

it('takes a flagged item out of its game at once, and a steward\'s restore brings it back', function () {
    foreach (MADE_GAMES as $slug) {
        $item = itemOf($slug);
        $this->actingAs($this->adult)->postJson("/games/items/{$item->id}/flag", ['reason' => 'This looks wrong'])
            ->assertOk()->assertJson(['flagged' => true]);
        expect($item->fresh()->review_state)->toBe('flagged')
            ->and($item->flags()->open()->sole()->person_id)->toBe($this->adult->id);
        // Gone for everyone, stewards too: the game never deals it.
        foreach ([$this->adult, $this->steward] as $person) {
            expect(collect(gamePage($this, $person, $slug)['items'])->pluck('id'))->not->toContain($item->id);
        }
        app(\App\Support\Packs::class)->restore($item->fresh(), $this->steward);
        expect(collect(gamePage($this, $this->adult, $slug)['items'])->pluck('id'))->toContain($item->id)
            ->and($item->flags()->sole()->resolution)->toBe('restored');
    }
});

it('needs a short reason to flag', function () {
    $item = itemOf('which-sermon');
    $this->actingAs($this->adult)->postJson("/games/items/{$item->id}/flag", ['reason' => 'x'])->assertStatus(422);
    expect($item->fresh()->review_state)->toBe('unreviewed');
});

it('records a score when a game is finished, as the classic games do', function () {
    foreach (MADE_GAMES as $slug) {
        $this->actingAs($this->adult)->postJson('/scores/classic', ['game' => $slug])->assertOk()->assertJson(['recorded' => true]);
    }
    expect(Score::query()->where('person_id', $this->adult->id)->where('source', 'classic')->count())->toBe(6);
    // The page reports by the same route, with its own token.
    expect(file_get_contents(public_path('app/made.js')))->toContain("fetch('/scores/classic'");
});

// The steward screens ---------------------------------------------------------

it('shows the game items list and the editor to stewards only', function () {
    $this->actingAs($this->steward)->get('/steward/game-items')->assertOk()->assertSee('Game items');
    $this->actingAs($this->steward)->get('/studio/games/verse-builder/new')->assertOk()->assertSee('name="book"', false);
    $this->actingAs($this->steward)->get('/studio/games/where-preached/new')->assertOk()->assertSee('data-act="find"', false);
    $this->actingAs($this->steward)->get('/studio/game-items/'.itemOf('finish-the-quote')->id)->assertOk()->assertSee('data-act="find"', false);
    $this->actingAs($this->steward)->get('/studio/games/ark/new')->assertNotFound();

    $child = Person::factory()->child($this->adult)->create();
    foreach ([$this->adult, $child] as $person) {
        $this->actingAs($person)->get('/steward/game-items')->assertForbidden();
        $this->actingAs($person)->get('/studio/games/verse-builder/new')->assertForbidden();
        $this->actingAs($person)->post('/studio/games/verse-builder', ['scripture' => 'John 11:35', 'text' => 'Jesus wept.'])->assertForbidden();
    }
    expect(GameItemResource::canCreate())->toBeFalse();
});

it('counts flagged game items on the steward\'s menu', function () {
    expect(GameItemResource::getNavigationBadge())->toBeNull();
    $this->actingAs($this->adult)->postJson('/games/items/'.itemOf('bible-journeys')->id.'/flag', ['reason' => 'Wrong place']);
    expect(GameItemResource::getNavigationBadge())->toBe('1');
});

it('lets a steward add, correct and remove an item, with the same reference rules', function () {
    $this->actingAs($this->steward);

    // A Bible item needs its Scripture, by the picker's fields.
    $this->post('/studio/games/verse-builder', ['text' => 'Jesus wept, and more words.'])->assertSessionHasErrors('scripture');
    $this->post('/studio/games/verse-builder', ['book' => 'John', 'chapter' => 11, 'verse' => 35, 'text' => 'Jesus wept.'])->assertSessionHasErrors('text');
    $this->post('/studio/games/verse-builder', ['book' => 'John', 'chapter' => 15, 'verse' => 12, 'text' => 'This is my commandment, That ye love one another, as I have loved you.'])
        ->assertRedirect();
    $item = GameItem::query()->latest('id')->firstOrFail();
    expect($item->ref_scripture)->toBe('John 15:12')->and($item->origin)->toBe('family')
        ->and($item->review_state)->toBe('reviewed')->and($item->author_id)->toBe($this->steward->id);
    expect(collect(gamePage($this, $this->adult, 'verse-builder')['items'])->pluck('id'))->toContain($item->id);
    $this->actingAs($this->steward);

    // A journey stop: its place, position, question and answers.
    $this->post('/studio/games/bible-journeys', ['book' => 'Acts', 'chapter' => 9, 'verse' => 3, 'journey' => 'Saul to Damascus', 'stop' => 1,
        'place' => 'Damascus', 'lat' => 33.51, 'lon' => 36.29, 'question' => 'What shined round about him?', 'answers' => ['A light from heaven', 'A star'], 'correct' => 0])
        ->assertRedirect();
    expect(GameItem::query()->latest('id')->first()->data)->toMatchArray(['journey' => 'Saul to Damascus', 'place' => 'Damascus', 'answers' => ['A light from heaven', 'A star'], 'correct' => 0]);
    $this->post('/studio/games/bible-journeys', ['book' => 'Acts', 'chapter' => 9, 'verse' => 3, 'journey' => 'X', 'stop' => 1, 'place' => 'Y', 'question' => 'Q?', 'answers' => ['A', 'A']])
        ->assertSessionHasErrors(['lat', 'answers']);

    // Catalogue-only items: a dated sermon, and three others from different places.
    $undated = Sermon::query()->whereNull('date')->firstOrFail();
    $this->post('/studio/games/sermon-timeline', ['sermon' => $undated->code])->assertSessionHasErrors('sermon');
    $this->post('/studio/games/sermon-timeline', ['sermon' => '99-0000'])->assertSessionHasErrors('sermon');
    $jeff = Sermon::query()->where('location', 'Jeffersonville, IN')->orderBy('code')->limit(2)->pluck('code')->all();
    $this->post('/studio/games/where-preached', ['sermon' => '47-0412', 'others' => [$jeff[0], $jeff[1], '47-1102']])->assertSessionHasErrors('others');
    $this->post('/studio/games/where-preached', ['sermon' => '47-0412', 'others' => [$jeff[0], '47-1102', '54-0721']])->assertRedirect();

    // Correcting a flagged item resolves its flag; removing takes it out for good.
    $flagged = itemOf('finish-the-quote');
    app(\App\Support\Packs::class)->flag($flagged, $this->adult, 'Wrong word');
    $data = app(GameItems::class)->dataOf($flagged->fresh());
    $this->put("/studio/game-items/{$flagged->id}", ['wrong' => ['hat', 'coat', 'boot']] + $data)->assertRedirect("/studio/game-items/{$flagged->id}");
    expect($flagged->fresh()->review_state)->toBe('reviewed')->and($flagged->fresh()->data['wrong'])->toBe(['hat', 'coat', 'boot'])
        ->and($flagged->flags()->sole()->resolution)->toBe('corrected');
    $this->delete("/studio/game-items/{$flagged->id}")->assertRedirect('/steward/game-items');
    expect(GameItem::query()->find($flagged->id))->toBeNull()->and(GameItem::withTrashed()->find($flagged->id))->not->toBeNull();
});

it('attaches a Message quote only word for word from the installed text, or as already stored', function () {
    $this->actingAs($this->steward);
    $item = itemOf('finish-the-quote');
    $data = app(GameItems::class)->dataOf($item);

    // Without the library text: the stored quote is kept; nothing else is accepted.
    $this->put("/studio/game-items/{$item->id}", $data)->assertSessionHasNoErrors();
    $this->put("/studio/game-items/{$item->id}", ['quote' => $data['quote'].' And more.'] + $data)->assertSessionHasErrors('quote');
    $this->post('/studio/games/which-sermon', ['sermon' => '47-0412', 'paragraph' => 3, 'quote' => 'Faith is the substance.', 'others' => ['47-1102', '54-0721', '50-0827A']])
        ->assertSessionHasErrors('quote');

    // With the text installed: exactly the paragraph's words, byte for byte.
    $sermon = Sermon::query()->where('code', '47-1123')->sole();
    SermonParagraph::query()->create(['sermon_id' => $sermon->id, 'number' => 5, 'text' => 'We will speak tonight on The Children of Israel, and their journey.']);
    $this->post('/studio/games/which-sermon', ['sermon' => '47-1123', 'paragraph' => 5, 'quote' => 'We will speak tonight on The Children of Israel', 'others' => ['47-1102', '54-0721', '50-0827A']])
        ->assertSessionHasNoErrors()->assertRedirect();
    expect(GameItem::query()->latest('id')->first()->quote)->toBe('We will speak tonight on The Children of Israel');
    $this->post('/studio/games/which-sermon', ['sermon' => '47-1123', 'paragraph' => 5, 'quote' => 'We will speak tonight on the children of Israel', 'others' => ['47-1102', '54-0721', '50-0827A']])
        ->assertSessionHasErrors('quote');
    // The missing word must stand in the quote once.
    $this->post('/studio/games/finish-the-quote', ['sermon' => '47-1123', 'paragraph' => 5, 'quote' => 'We will speak tonight on The Children of Israel, and their journey.', 'answer' => 'boat', 'wrong' => ['a', 'b', 'c']])
        ->assertSessionHasErrors('answer');
});
