<?php

use App\Models\Game;
use App\Models\Person;
use App\Models\Score;
use App\Support\Languages;
use Database\Seeders\GameSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;

uses(RefreshDatabase::class);

/*
 * Milestone 12: the installable app and its offline page, data saver per
 * person and per device, scores finished offline, and the language picker.
 */

beforeEach(function () {
    $this->steward = completeSetup();
    $this->adult = Person::factory()->create(['name' => 'Bola']);
});

// ---- The installable app --------------------------------------------------

it('describes the app in a manifest for the signed-in family, with its icons', function () {
    $this->get('/manifest.webmanifest')->assertRedirect();
    $manifest = $this->actingAs($this->adult)->get('/manifest.webmanifest')->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')->json();

    expect($manifest['name'])->toBe('The Adeyemi Family · Family Fun')
        ->and($manifest['start_url'])->toBe('/home')
        ->and($manifest['display'])->toBe('standalone')
        ->and(collect($manifest['icons'])->pluck('sizes')->all())->toContain('192x192', '512x512');
    foreach ($manifest['icons'] as $icon) {
        expect(public_path(parse_url($icon['src'], PHP_URL_PATH)))->toBeFile()
            ->and($icon['src'])->toStartWith('/');
    }
    // Every family page links it; the service worker is a file of its own.
    $this->actingAs($this->adult)->get('/home')->assertSee('rel="manifest" href="/manifest.webmanifest"', false);
    expect(public_path('sw.js'))->toBeFile();
});

it('keeps the offline page free of anyone’s name or details', function () {
    $this->adult->update(['data_saver' => true]);
    $html = $this->actingAs($this->adult)->get('/offline')->assertOk()
        ->assertSee('You are offline')->assertSee('Games you have opened before play without a connection.')
        ->getContent();
    expect($html)->not->toContain('Bola')->not->toContain('data-me=')->not->toContain('data-lite-person');
});

it('lets the service worker keep only pages that make sense offline, never sign-in or steward pages', function () {
    $sw = file_get_contents(public_path('sw.js'));
    preg_match('/const KEPT_PAGES = (\/.*\/);/', $sw, $m);
    $kept = fn (string $path) => preg_match('~'.substr($m[1], 1, -1).'~', $path) === 1;
    foreach (['/home', '/play', '/play/ark', '/packs/3', '/practice/3', '/discover', '/discover/12', '/league', '/credits', '/nights', '/games/verse-builder'] as $path) {
        expect($kept($path))->toBeTrue($path);
    }
    foreach (['/', '/who', '/who/3', '/steward', '/studio', '/village', '/live/123456', '/setup', '/invite/abc', '/nights/new', '/offline', '/children'] as $path) {
        expect($kept($path))->toBeFalse($path);
    }
    // Nothing is ever fetched from another host.
    expect($sw)->not->toMatch('/https?:\/\//');
});

// ---- Data saver ------------------------------------------------------------

it('keeps a person’s own data saver choice, for their devices that have made none', function () {
    $this->postJson('/me/data-saver', ['on' => true])->assertUnauthorized();
    $this->actingAs($this->adult)->get('/home')->assertDontSee('data-lite-person', false)->assertSee('data-me="'.$this->adult->id.'"', false);

    $this->actingAs($this->adult)->postJson('/me/data-saver', ['on' => true])->assertOk()->assertJson(['on' => true]);
    expect($this->adult->fresh()->data_saver)->toBeTrue();
    $this->actingAs($this->adult)->get('/home')->assertSee('data-lite-person="1"', false);
    $this->actingAs($this->adult)->get('/offline')->assertDontSee('data-lite-person', false);

    $this->actingAs($this->adult)->postJson('/me/data-saver', ['on' => false])->assertOk();
    $this->actingAs($this->adult)->get('/home')->assertSee('data-lite-person="0"', false);
    $this->actingAs($this->adult)->postJson('/me/data-saver', ['on' => 'maybe'])->assertUnprocessable();
    // Someone else's choice is their own.
    $this->actingAs($this->steward)->get('/home')->assertDontSee('data-lite-person', false);
});

it('turns data saver on by default for a browser that asks to save data', function () {
    $this->actingAs($this->adult)->get('/home')->assertDontSee('data-lite-hint', false);
    $this->actingAs($this->adult)->withHeader('Save-Data', 'on')->get('/home')->assertSee('data-lite-hint="1"', false);
    $this->withHeader('Save-Data', 'on')->get('/')->assertSee('data-lite-hint="1"', false);
});

// ---- Scores finished offline ---------------------------------------------

it('counts a game finished offline at the time it was played, within the last week', function () {
    $this->seed(GameSeeder::class);
    $this->travelTo(now()->setTime(12, 0));
    $played = now()->subHours(3);

    $this->actingAs($this->adult)->postJson('/scores/classic', ['game' => 'ark', 'played_at' => $played->toIso8601String()])
        ->assertOk()->assertJson(['recorded' => true, 'points' => 20]);
    expect(Score::query()->sole()->played_at->equalTo($played))->toBeTrue();

    // The same game reported again within five minutes of that time is not counted again;
    // another game now is.
    $this->actingAs($this->adult)->postJson('/scores/classic', ['game' => 'ark', 'played_at' => $played->copy()->addMinutes(2)->toIso8601String()])
        ->assertJson(['recorded' => false]);
    $this->actingAs($this->adult)->postJson('/scores/classic', ['game' => 'ark'])->assertJson(['recorded' => true]);

    // Older than a week, in the future or not a time: counted as now.
    $game = Game::query()->where('slug', 'connect4')->firstOrFail();
    foreach ([now()->subDays(8)->toIso8601String(), now()->addHour()->toIso8601String(), 'yesterday-ish'] as $i => $at) {
        $this->travel(10)->minutes();
        $this->actingAs($this->adult)->postJson('/scores/classic', ['game' => 'connect4', 'played_at' => $at])->assertJson(['recorded' => true]);
        expect(Score::query()->where('game_id', $game->id)->latest('id')->first()->played_at->equalTo(now()))->toBeTrue("case $i");
    }
});

it('keeps the classic games’ script and the platform pages in step about offline scores', function () {
    $scores = file_get_contents(public_path('classic/scores.js'));
    $outbox = file_get_contents(public_path('app/outbox.js'));
    $made = file_get_contents(public_path('app/made.js'));
    foreach ([$scores, $made] as $js) {
        expect($js)->toContain("'ff.outbox'")->toContain("'ff.who'");
    }
    expect($outbox)->toContain("const KEY = 'ff.outbox'")->toContain("'ff.who'")->toContain('played_at');
});

// ---- Languages ---------------------------------------------------------------

it('shows the language picker only when more than one language is installed', function () {
    $this->get('/')->assertDontSee('id="lang-pick"', false);
    $this->actingAs($this->adult)->get('/home')->assertDontSee('id="lang-pick"', false);
    expect(app(Languages::class)->installed())->toBe(['en' => 'English']);

    // A second language: a folder in lang/ naming itself.
    $dir = sys_get_temp_dir().'/ff-lang-'.uniqid();
    File::copyDirectory(lang_path(), $dir);
    File::ensureDirectoryExists("$dir/cy");
    File::put("$dir/cy/common.php", "<?php return ['language' => 'Cymraeg'];");
    app()->useLangPath($dir);
    app()->forgetInstance(Languages::class);
    try {
        expect(app(Languages::class)->installed())->toBe(['en' => 'English', 'cy' => 'Cymraeg']);
        $this->actingAs($this->adult)->get('/home')->assertSee('id="lang-pick"', false)->assertSee('Cymraeg')
            ->assertSee('<option value="en" lang="en" selected>English</option>', false);
        $this->get('/')->assertSee('id="lang-pick"', false);

        // Choosing remembers it on this browser and returns to the same page.
        $this->actingAs($this->adult)->get('/play?lang=cy&age=8')->assertRedirect('/play?age=8')->assertCookie('ff_lang', 'cy', false);
        $this->actingAs($this->adult)->withUnencryptedCookie('ff_lang', 'cy')->get('/home')->assertSee('<html lang="cy"', false);
        // A language that is not installed is ignored.
        $this->actingAs($this->adult)->get('/play?lang=xx')->assertOk();
        $this->actingAs($this->adult)->withUnencryptedCookie('ff_lang', 'xx')->get('/home')->assertSee('<html lang="en"', false);
        // The pseudo-locale is never offered.
        expect(app(Languages::class)->installed())->not->toHaveKey('en-XA');
    } finally {
        app()->useLangPath(base_path('lang'));
        app()->forgetInstance(Languages::class);
        File::deleteDirectory($dir);
    }
});

it('writes numbers the way the chosen language does', function () {
    app()->setLocale('en');
    expect(Number::format(12345))->toBe('12,345');
    $this->actingAs($this->adult)->withUnencryptedCookie('ff_lang', 'en-XA')->get('/home')->assertOk();
    expect(app()->getLocale())->toBe('en-XA');
});
