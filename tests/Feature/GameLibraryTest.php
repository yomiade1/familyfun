<?php

use App\Filament\Resources\Games\GameResource;
use App\Filament\Resources\Games\Pages\EditGame;
use App\Filament\Resources\Games\Pages\ListGames;
use App\Models\Game;
use App\Models\Person;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Every game page in public/classic/, leaving out the age pages and 404 (as tests/Browser/watch.js does). */
function classicGamePages(): array
{
    $slugs = collect(glob(public_path('classic/*.html')))
        ->map(fn (string $file) => basename($file, '.html'))
        ->reject(fn (string $slug) => str_starts_with($slug, 'ages-') || $slug === '404')
        ->sort()->values()->all();

    return $slugs;
}

const BIBLE_SHELF = ['ark', 'charades', 'who-am-i', 'scramble', 'bible', 'pilgrim'];

beforeEach(function () {
    $this->steward = completeSetup();
    $this->seed(GameSeeder::class);
});

// The catalogue -------------------------------------------------------------

it('registers all 31 existing games, each with its page', function () {
    $pages = classicGamePages();
    expect($pages)->toHaveCount(31);

    $games = Game::query()->orderBy('slug')->get();
    expect($games->pluck('slug')->all())->toBe($pages);

    foreach ($games as $game) {
        expect($game->type)->toBe('classic')
            ->and($game->published)->toBeTrue()
            ->and($game->path)->toBe("classic/{$game->slug}.html")
            ->and(is_file(public_path($game->path)))->toBeTrue()
            ->and($game->title)->not->toBeEmpty()
            ->and($game->description)->not->toBeEmpty()
            ->and($game->players)->not->toBeEmpty()
            ->and($game->picture)->not->toBeEmpty();
    }
});

it('puts the six Bible games on the Bible shelf and every other game on Learning', function () {
    $shelves = Game::query()->pluck('shelf', 'slug');

    foreach ($shelves as $slug => $shelf) {
        expect($shelf, $slug)->toBe(in_array($slug, BIBLE_SHELF, true) ? 'bible' : 'learning');
    }
    expect($shelves->filter(fn ($s) => $s === 'bible'))->toHaveCount(6)
        ->and($shelves->filter(fn ($s) => $s === 'message'))->toHaveCount(0);
});

it('takes titles, players and minimum ages from the games\' own pages', function () {
    // Each learning game is listed on its age page with "players · Ages N ..."
    foreach (['ages-3-7', 'ages-8-12', 'ages-12-up'] as $agePage) {
        $html = file_get_contents(public_path("classic/{$agePage}.html"));
        preg_match_all('#<a class="game" href="([a-z0-9-]+)\.html">.*?<span class="name">(.*?)</span>.*?<span class="meta">(.*?) · Ages (\d+)#s', $html, $cards, PREG_SET_ORDER);
        expect($cards)->toHaveCount(8);
        foreach ($cards as [, $slug, $name, $players, $age]) {
            $game = Game::query()->where('slug', $slug)->sole();
            expect($game->title)->toBe(html_entity_decode($name))
                ->and($game->players)->toBe($players)
                ->and($game->min_age)->toBe((int) $age);
        }
    }
    // The Bible games and Connect Four, from their landing-page cards.
    foreach (['ark', 'charades', 'who-am-i', 'scramble', 'bible', 'pilgrim', 'connect4'] as $slug) {
        $game = Game::query()->where('slug', $slug)->sole();
        expect($game->title)->toBe(__("landing.game.$slug.name"))
            ->and(__("landing.game.$slug.meta"))->toStartWith($game->players);
        preg_match('/Ages (\d+)/', __("landing.game.$slug.meta"), $m);
        expect($game->min_age)->toBe(isset($m[1]) ? (int) $m[1] : null);
    }
});

it('seeds safely on every start, keeping a steward\'s changes', function () {
    Game::query()->where('slug', 'connect4')->update(['shelf' => 'bible', 'published' => false, 'min_age' => 9, 'description' => 'Changed.']);
    Game::query()->where('slug', 'ark')->delete();

    $this->seed(DatabaseSeeder::class);

    // The 31 classic games and, from Milestone 11, the six Bible and Message games.
    expect(Game::query()->count())->toBe(31 + 6);
    $connect4 = Game::query()->where('slug', 'connect4')->sole();
    expect($connect4->shelf)->toBe('bible')
        ->and($connect4->published)->toBeFalse()
        ->and($connect4->min_age)->toBe(9)
        ->and($connect4->description)->toBe('Changed.');
    expect(Game::query()->where('slug', 'ark')->value('title'))->toBe('Noah’s Ark Animal Match');
});

it('covers all 31 games in docs/GAME-AUDIT.md and flags plain games for the owner', function () {
    $audit = file_get_contents(base_path('docs/GAME-AUDIT.md'));

    foreach (Game::query()->get() as $game) {
        expect(preg_match('/^\| `'.preg_quote($game->slug, '/').'` \|.*\| (Bible|Learning) \|.+\|/m', $audit), $game->slug)->toBe(1);
        expect($audit)->toContain('| `'.$game->slug.'` | '.str_replace('|', '\|', $game->title).' | '.($game->shelf === 'bible' ? 'Bible' : 'Learning').' |');
    }
    expect($audit)->toMatch('/^\| `connect4` \|.*\*\*Flagged/m');
});

// The Play screen -----------------------------------------------------------

it('lists every game on its shelf, with an explained empty Message shelf', function () {
    $html = $this->actingAs($this->steward)->get('/play')->assertOk()
        ->assertSee('<a href="/play"  aria-current="page" >', false)
        ->assertSee('31 games match.')
        ->assertDontSee('Coming soon')
        ->getContent();

    foreach (Game::query()->get() as $game) {
        expect($html)->toContain('<a href="/play/'.$game->slug.'">');
    }
    // Shelves in order, each game under its own.
    $bible = strpos($html, 'id="shelf-bible"');
    $message = strpos($html, 'id="shelf-message"');
    $learning = strpos($html, 'id="shelf-learning"');
    expect($bible)->toBeLessThan($message)->and($message)->toBeLessThan($learning);
    expect(strpos($html, '/play/pilgrim"'))->toBeGreaterThan($bible)->toBeLessThan($message);
    expect(strpos($html, '/play/connect4"'))->toBeGreaterThan($learning);
    expect(substr($html, $message, $learning - $message))
        ->toContain('This shelf is being filled')
        ->toContain('quote the sermon word for word');
});

it('filters by the youngest player\'s age and by search, without a script', function () {
    $this->actingAs($this->steward);

    $html = $this->get('/play?age=3')->assertOk()->getContent();
    $shown = fn (string $html) => collect(Game::query()->get())->filter(
        fn (Game $g) => preg_match('#<li data-min-age="[^"]*" data-text="[^"]*" >\s*<a href="/play/'.$g->slug.'">#', $html)
    )->pluck('slug')->sort()->values()->all();

    $expected = Game::query()->get()->filter(fn (Game $g) => $g->min_age === null || $g->min_age <= 3)->pluck('slug')->sort()->values()->all();
    expect($shown($html))->toBe($expected)->and(count($expected))->toBe(11); // 8 for ages 3 to 7, and the three with no age
    expect($html)->toContain('11 games match.');

    $html = $this->get('/play?q=noah')->getContent();
    expect($shown($html))->toBe(['ark'])->and($html)->toContain('1 game matches.');

    $html = $this->get('/play?q='.urlencode("Noah's ark"))->getContent();
    expect($shown($html))->toBe(['ark']);

    $html = $this->get('/play?q=bible&age=8')->getContent();
    expect($shown($html))->toBe(['bible', 'charades', 'quiz-bowl', 'scramble', 'who-am-i']);

    $html = $this->get('/play?q=zzzz')->getContent();
    expect($shown($html))->toBe([])->and($html)->toContain('No games match.');

    // Unknown ages are ignored.
    expect($shown($this->get('/play?age=6')->getContent()))->toHaveCount(31);
});

it('opens a classic game in the platform frame, with the family name and a way back', function () {
    foreach (Game::query()->get() as $game) {
        $this->actingAs($this->steward)->get("/play/{$game->slug}")->assertOk()
            ->assertSee('<iframe id="game" src="/classic/'.$game->slug.'.html"', false)
            ->assertSee('href="/play"', false)
            ->assertSee('The Adeyemi Family')
            ->assertSee(e($game->title), false);
    }
    $this->get('/play/no-such-game')->assertNotFound();
});

it('sends the games\' own "All games" link to the Play screen', function () {
    $this->get('/classic/index.html')->assertRedirect('/play');
    // Signed out, the Play screen leads on to the landing page.
    $this->get('/play')->assertRedirect('/');
    $this->get('/play/ark')->assertRedirect('/');
});

// Publishing ----------------------------------------------------------------

it('removes an unpublished game for everyone but stewards', function () {
    $adult = Person::factory()->create();
    $child = Person::factory()->child($adult)->create();
    Game::query()->where('slug', 'ark')->update(['published' => false]);

    foreach ([$adult, $child] as $person) {
        $this->actingAs($person)->get('/play')->assertOk()
            ->assertDontSee('/play/ark"', false)->assertSee('/play/charades"', false)
            ->assertSee('30 games match.');
        $this->actingAs($person)->get('/play/ark')->assertNotFound();
    }

    $this->actingAs($this->steward)->get('/play')->assertSee('/play/ark"', false)->assertSee('Hidden from the family');
    $this->actingAs($this->steward)->get('/play/ark')->assertOk();
});

// Children's ages -----------------------------------------------------------

it('shows a child only the games at or below their age when a birth year is set', function () {
    $this->travelTo(Carbon::parse('2026-06-01 12:00', 'Africa/Lagos'));
    $child = Person::factory()->child()->create(['birth_year' => 2019]); // 7 this year
    expect($child->age())->toBe(7);

    $html = $this->actingAs($child)->get('/play')->assertOk()->assertSee('Showing the games for age 7 and under.')->getContent();
    foreach (Game::query()->get() as $game) {
        $visible = $game->min_age === null || $game->min_age <= 7;
        expect(str_contains($html, '/play/'.$game->slug.'"'), $game->slug)->toBe($visible);
        $this->actingAs($child)->get("/play/{$game->slug}")->assertStatus($visible ? 200 : 404);
    }
    // The eight for ages 3 to 7, the four Bible games for 5 and up, and the three with no age.
    expect(Game::query()->visibleTo($child)->count())->toBe(15);

    $older = Person::factory()->child()->create(['birth_year' => 2014]); // 12
    expect(Game::query()->visibleTo($older)->count())->toBe(31);
});

it('shows a child with no birth year every published game, and never limits grown-ups by age', function () {
    $child = Person::factory()->child()->create(['birth_year' => null]);
    expect(Game::query()->visibleTo($child)->count())->toBe(31);
    $this->actingAs($child)->get('/play')->assertDontSee('Showing the games for age');

    $adult = Person::factory()->create(['birth_year' => 2020]);
    expect(Game::query()->visibleTo($adult)->count())->toBe(31);
});

// The steward screens -------------------------------------------------------

it('shows the game library\'s steward screens only to stewards', function () {
    $this->actingAs($this->steward)->get('/steward/games')->assertOk()->assertSee('Noah’s Ark Animal Match');
    $ark = Game::query()->where('slug', 'ark')->sole();
    $this->get('/steward/games/ark/edit')->assertOk();

    $adult = Person::factory()->create();
    $this->actingAs($adult)->get('/steward/games')->assertForbidden();
    $this->actingAs(Person::factory()->child($adult)->create())->get('/steward/games')->assertForbidden();
    expect(GameResource::canCreate())->toBeFalse();
});

it('lets a steward publish and unpublish a game from the list', function () {
    $this->actingAs($this->steward);
    $ark = Game::query()->where('slug', 'ark')->sole();

    Livewire::test(ListGames::class)->callTableAction('togglePublished', $ark);
    expect($ark->fresh()->published)->toBeFalse();

    Livewire::test(ListGames::class)->callTableAction('togglePublished', $ark);
    expect($ark->fresh()->published)->toBeTrue();
});

it('lets a steward change a game\'s shelf, description, minimum age and publishing', function () {
    $this->actingAs($this->steward);
    $game = Game::query()->where('slug', 'connect4')->sole();

    Livewire::test(EditGame::class, ['record' => $game->slug])
        ->assertSet('data.title', 'Connect Four')
        ->set('data.shelf', 'message')
        ->set('data.description', 'Four in a row.')
        ->set('data.min_age', 6)
        ->set('data.published', false)
        ->call('save')
        ->assertHasNoFormErrors();

    $game->refresh();
    expect($game->shelf)->toBe('message')
        ->and($game->description)->toBe('Four in a row.')
        ->and($game->min_age)->toBe(6)
        ->and($game->published)->toBeFalse()
        ->and($game->title)->toBe('Connect Four');

    // Moved to the Message shelf, it shows there instead of the empty state.
    Livewire::test(EditGame::class, ['record' => $game->slug])->set('data.published', true)->call('save');
    $html = $this->get('/play')->getContent();
    $message = substr($html, strpos($html, 'id="shelf-message"'), strpos($html, 'id="shelf-learning"') - strpos($html, 'id="shelf-message"'));
    expect($message)->toContain('/play/connect4"')->not->toContain('This shelf is being filled');

    // Clearing the minimum age means any age.
    Livewire::test(EditGame::class, ['record' => $game->slug])->set('data.min_age', null)->call('save')->assertHasNoFormErrors();
    expect($game->fresh()->min_age)->toBeNull();
});

it('refuses a shelf that does not exist, an empty description and an impossible age', function () {
    $this->actingAs($this->steward);
    $game = Game::query()->where('slug', 'ark')->sole();

    Livewire::test(EditGame::class, ['record' => $game->slug])
        ->set('data.shelf', 'cartoons')
        ->set('data.description', '')
        ->set('data.min_age', 140)
        ->call('save')
        ->assertHasFormErrors(['shelf', 'description', 'min_age']);

    expect($game->fresh()->shelf)->toBe('bible');
});

it('cannot change a game\'s title or page from the edit screen', function () {
    $this->actingAs($this->steward);
    $game = Game::query()->where('slug', 'ark')->sole();

    Livewire::test(EditGame::class, ['record' => $game->slug])
        ->set('data.title', 'Something else')
        ->call('save');

    expect($game->fresh()->title)->toBe('Noah’s Ark Animal Match')
        ->and($game->fresh()->path)->toBe('classic/ark.html');
});
