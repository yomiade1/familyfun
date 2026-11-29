<?php

use App\Live\LiveGames;
use App\Models\Article;
use App\Models\GameItem;
use App\Models\GameNight;
use App\Models\Home;
use App\Models\Note;
use App\Models\Pack;
use App\Models\Person;
use App\Support\Devices;
use App\Support\Invitations;
use App\Support\PseudoLocale;
use App\Support\Settings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;

uses(RefreshDatabase::class);

/*
 * The pseudo-locale (Milestone 12) on every page: every page is opened in
 * the pseudo-locale, where each string from the translation files is
 * accented and wrapped in ⟦ ⟧, and no words may be left that come from
 * neither a translation file nor the family's own data (names, quizzes,
 * games, sermons...). That proves no string is missed, in the app's pages
 * and in the steward screens alike. tests/Browser/offline.spec.js does the
 * same in a browser, after the page scripts have run, and checks that
 * nothing breaks with text 40% longer.
 */

/** Words dates are written with: they come from the date library for each language, not from our files. */
const DATE_WORDS = '/\b(ago|from now|seconds?|minutes?|hours?|days?|weeks?|months?|years?|January|February|March|April|May|June|July|August|September|October|November|December|Jan|Feb|Mar|Apr|Jun|Jul|Aug|Sep|Sept|Oct|Nov|Dec|Monday|Tuesday|Wednesday|Thursday|Friday|Saturday|Sunday|Mon|Tue|Wed|Thu|Fri|Sat|Sun|AM|PM|am|pm)\b/';

/** GET routes that are not pages: data for scripts, files, and framework routes. */
const NOT_PAGES = [
    'live.state' => 'data for the live quiz script',
    'live.quote' => 'data for the live quiz script',
    'nights.times' => 'data for the planning form script',
    'nights.lobby' => 'data for the banner script',
    'nights.calendar' => 'a calendar file',
    'packs.export' => 'a quiz file',
    'discover.picture' => 'a picture',
    'studio.sermons' => 'data for the sermon picker script',
    'studio.paragraph' => 'data for the sermon picker script',
    'studio.text' => 'data for the sermon picker script',
    'manifest' => 'the app manifest, checked below',
    'live.join-link' => 'a redirect to the game',
    'setup' => 'gone (404) once setup is done; checked on a fresh install below',
    'prototype.platform' => 'the design prototype, kept as it was (Milestone 1)',
    'filament.exports.download' => 'a file',
    'filament.imports.failed-rows.download' => 'a file',
    'storage.local' => 'a file',
    'livewire.preview-file' => 'a file',
    'backups.download' => 'a backup file',
];

/** Every string the family's own data holds, so names, quizzes and sermons may appear on pages. */
function familyData(): string
{
    $strings = [];
    $collect = function ($value) use (&$collect, &$strings) {
        if (is_array($value)) {
            array_walk($value, $collect);
        } elseif (is_string($value) && $value !== '') {
            $decoded = str_starts_with(ltrim($value), '{') || str_starts_with(ltrim($value), '[') ? json_decode($value, true) : null;
            is_array($decoded) ? $collect($decoded) : $strings[] = $value;
        }
    };
    foreach (Schema::getTableListing() as $table) {
        $table = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
        if (in_array($table, ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'], true)) {
            continue;
        }
        foreach (DB::table($table)->get() as $row) {
            $collect((array) $row);
        }
    }

    // Lists bundled as data: the books of the King James Bible (Scripture
    // references are written with their names), the map's cities, and the
    // time zone names of the world's time zone database.
    $collect(array_keys(require resource_path('data/bible-books.php')));
    $collect(require resource_path('data/cities.php'));
    foreach (DateTimeZone::listIdentifiers() as $zone) {
        $strings[] = $zone;
        $strings[] = str_replace(['/', '_'], [' ', ' '], $zone);
    }

    return "\n".implode("\n", $strings)."\n";
}

/** What is left on a page once translated strings and family data are taken out. */
function untranslated(string $html, string $data): array
{
    $doc = new DOMDocument;
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    foreach (iterator_to_array($xp->query('//script|//style|//template|//svg|//noscript')) as $node) {
        $node->parentNode->removeChild($node);
    }
    $texts = [];
    foreach ($xp->query('//body//text()') as $node) {
        $texts[] = $node->nodeValue;
    }
    foreach ($xp->query('//title') as $node) {
        $texts[] = $node->textContent;
    }
    foreach ($xp->query('//*[@aria-label or @title or @placeholder or @alt or @aria-description]') as $node) {
        foreach (['aria-label', 'title', 'placeholder', 'alt', 'aria-description'] as $attr) {
            if ($node->hasAttribute($attr)) {
                $texts[] = $node->getAttribute($attr);
            }
        }
    }
    foreach ($xp->query('//input[@type="submit" or @type="button"]/@value') as $attr) {
        $texts[] = $attr->nodeValue;
    }

    $left = [];
    foreach ($texts as $text) {
        // Translated strings, innermost first (one may hold another).
        do {
            $text = preg_replace('/'.PseudoLocale::OPEN.'[^'.PseudoLocale::OPEN.PseudoLocale::CLOSE.']*'.PseudoLocale::CLOSE.'/u', ' ', $text, -1, $n);
        } while ($n > 0);
        foreach (preg_split('/\s*(?:[·|•—–,;:()\[\]"“”‘’…\/]|\s{2,}|\n)\s*/u', $text) as $part) {
            // Pictures (emoji) beside a name are not words.
            $part = trim(preg_replace('/^[^\p{L}\p{N}]+|[^\p{L}\p{N}.!?]+$/u', '', $part));
            if (! preg_match('/[A-Za-z]{2,}/', $part)) {
                continue;
            }
            if (str_contains($data, $part) || preg_match('/^(https?:\/\/|www\.)\S+$|^[\w.-]+\.(org|com)$/', $part)) {
                continue;
            }
            $rest = trim(preg_replace([DATE_WORDS, '/\d+/'], ' ', $part));
            if (preg_match('/[A-Za-z]{2,}/', $rest)) {
                $left[] = $part;
            }
        }
    }

    return array_values(array_unique($left));
}

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->steward = completeSetup();
    $this->home = Home::factory()->create(['name' => 'Lagos house', 'city' => 'Lagos']);
    $this->steward->update(['home_id' => $this->home->id]);
    $this->adult = Person::factory()->create(['name' => 'Bola', 'home_id' => $this->home->id]);
    $this->child = Person::factory()->child($this->adult)->create(['name' => 'Tobi', 'home_id' => $this->home->id]);
    $this->pack = Pack::query()->where('shelf', 'message')->firstOrFail();
    $this->night = GameNight::query()->create(['title' => 'Friday quiz', 'starts_at' => now()->addDay(), 'timezone' => 'Africa/Lagos', 'created_by' => $this->steward->id]);
    Note::query()->create(['from_id' => $this->adult->id, 'home_id' => $this->home->id, 'text' => 'See you on Sunday']);
    $this->live = app(LiveGames::class)->host($this->steward, $this->pack);
    $this->article = Article::query()->firstOrFail();
    $this->item = GameItem::query()->firstOrFail();
    $this->data = familyData();
});

afterEach(function () {
    SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false;
});

it('finds words left untranslated, so the check itself works', function () {
    expect(untranslated('<p>Hello there</p>', "\n"))->toBe(['Hello there'])
        ->and(untranslated('<p>⟦Ĥéļļö⟧ Bob</p><button aria-label="Close it">x</button>', "\nBob\n"))->toBe(['Close it'])
        ->and(untranslated('<p>⟦Ŵöŕð ⟦íñ⟧ ŵöŕð⟧ · 12 March · 🎲 Number Fun</p>', "\nNumber Fun\n"))->toBe([]);
});

it('shows no string that is not in the translation files, on any page', function () {
    $pages = [
        'landing' => [null, '/'], 'home' => [$this->steward, '/home'], 'play' => [$this->steward, '/play'],
        'play.game' => [$this->steward, '/play/ark'], 'packs.show' => [$this->steward, "/packs/{$this->pack->id}"],
        'practice' => [$this->steward, "/practice/{$this->pack->id}"], 'studio' => [$this->steward, '/studio'],
        'studio.edit' => [$this->steward, "/studio/{$this->pack->id}"], 'live.show' => [$this->steward, "/live/{$this->live->code}"],
        'nights' => [$this->steward, '/nights'], 'nights.create' => [$this->steward, '/nights/new'],
        'nights.edit' => [$this->steward, "/nights/{$this->night->id}/edit"], 'credits' => [$this->steward, '/credits'],
        'league' => [$this->steward, '/league'], 'village' => [$this->steward, '/village'], 'village.inbox' => [$this->steward, '/village/inbox'],
        'village.note' => [$this->steward, "/village/note/{$this->home->id}"], 'discover' => [$this->steward, '/discover'],
        'discover.timeline' => [$this->steward, '/discover/timeline'], 'discover.atlas' => [$this->steward, '/discover/atlas'],
        'discover.show' => [$this->steward, "/discover/{$this->article->id}"], 'made.show' => [$this->steward, '/games/verse-builder'],
        'studio.articles.edit' => [$this->steward, "/studio/articles/{$this->article->id}"],
        'game-items.create' => [$this->steward, '/studio/games/finish-the-quote/new'], 'game-items.edit' => [$this->steward, "/studio/game-items/{$this->item->id}"],
        'children' => [$this->adult, '/children'], 'children.create' => [$this->adult, '/children/new'],
        'children.edit' => [$this->adult, "/children/{$this->child->id}"], 'offline' => [$this->steward, '/offline'],
        'who' => ['device', '/who'], 'who.pin' => ['device', "/who/{$this->adult->id}"], 'invite' => ['invite', null],
        'filament.steward.home' => [$this->steward, '/steward'],
        'filament.steward.resources.articles.index' => [$this->steward, '/steward/articles'],
        'filament.steward.resources.articles.view' => [$this->steward, "/steward/articles/{$this->article->id}"],
        'filament.steward.resources.game-items.index' => [$this->steward, '/steward/game-items'],
        'filament.steward.resources.game-nights.index' => [$this->steward, '/steward/game-nights'],
        'filament.steward.resources.games.index' => [$this->steward, '/steward/games'],
        'filament.steward.resources.games.edit' => [$this->steward, '/steward/games/ark/edit'],
        'filament.steward.resources.homes.index' => [$this->steward, '/steward/homes'],
        'filament.steward.resources.homes.create' => [$this->steward, '/steward/homes/create'],
        'filament.steward.resources.homes.edit' => [$this->steward, "/steward/homes/{$this->home->id}/edit"],
        'filament.steward.resources.notes.index' => [$this->steward, '/steward/notes'],
        'filament.steward.resources.packs.index' => [$this->steward, '/steward/packs'],
        'filament.steward.resources.packs.view' => [$this->steward, "/steward/packs/{$this->pack->id}"],
        'filament.steward.resources.people.index' => [$this->steward, '/steward/people'],
        'filament.steward.resources.people.create' => [$this->steward, '/steward/people/create'],
        'filament.steward.resources.people.edit' => [$this->steward, "/steward/people/{$this->adult->id}/edit"],
        'filament.steward.resources.people.invitation' => [$this->steward, "/steward/people/{$this->adult->id}/invitation"],
        'filament.steward.pages.sermon-library' => [$this->steward, '/steward/sermon-library'],
        'filament.steward.pages.settings' => [$this->steward, '/steward/settings'],
        'filament.steward.pages.backups' => [$this->steward, '/steward/backups'],
        'filament.steward.pages.health' => [$this->steward, '/steward/health'],
    ];

    // Every page of the app is here, or is not a page (and says why).
    $unlisted = [];
    foreach (app('router')->getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        $name = (string) $route->getName();
        if (! in_array('GET', $route->methods(), true) || $name === '' || str_starts_with($route->uri(), 'livewire-')) {
            continue;
        }
        if (! array_key_exists($name, $pages) && ! array_key_exists($name, NOT_PAGES)) {
            $unlisted[] = "$name ({$route->uri()})";
        }
    }
    expect($unlisted)->toBe([]);

    $problems = [];
    foreach ($pages as $name => [$who, $uri]) {
        $this->flushSession();
        auth()->logout();
        // Each page finds its language for itself, as on a real request, and
        // Livewire forgets the steward screens it drew for the page before.
        app()->setLocale('en');
        SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false;
        $request = $this->withUnencryptedCookie('ff_lang', 'en-XA');
        if ($who === 'device') {
            $request = $request->withCookie(Devices::COOKIE, rememberBrowser($this->adult, $this->steward));
        } elseif ($who === 'invite') {
            $uri = parse_url(app(Invitations::class)->create($this->adult, $this->steward), PHP_URL_PATH);
        } elseif ($who instanceof Person) {
            $request = $request->actingAs($who);
        }
        $response = $request->followingRedirects()->get($uri);
        if ($response->status() !== 200) {
            $problems[] = "$name $uri: HTTP {$response->status()}";

            continue;
        }
        expect($response->getContent())->toContain('lang="en-XA"');
        foreach (untranslated($response->getContent(), $this->data) as $text) {
            $problems[] = "$name $uri: $text";
        }
    }

    expect($problems)->toBe([]);
});

it('speaks the pseudo-locale on the setup screen of a fresh install, and in the app manifest', function () {
    app(Settings::class)->set(['setup_complete' => false]);
    $response = $this->withUnencryptedCookie('ff_lang', 'en-XA')->get('/setup');
    $response->assertOk();
    expect(untranslated($response->getContent(), $this->data))->toBe([]);
});

it('names the app in the pseudo-locale in its manifest', function () {
    $manifest = $this->withUnencryptedCookie('ff_lang', 'en-XA')->actingAs($this->steward)->get('/manifest.webmanifest')->assertOk()->json();
    expect($manifest['name'])->toStartWith(PseudoLocale::OPEN)
        ->and($manifest['description'])->toStartWith(PseudoLocale::OPEN)
        ->and($manifest['lang'])->toBe('en-XA');
});

it('makes every string 40% longer and keeps placeholders, plurals, tags and date formats', function () {
    $line = PseudoLocale::string('Hello there, :name');
    expect($line)->toContain(':name')->toStartWith('⟦')->toEndWith('⟧')
        ->and(mb_strlen($line))->toBeGreaterThanOrEqual((int) ceil(mb_strlen('Hello there, :name') * 1.4) - 1)
        ->and(PseudoLocale::string('{1} one game|[2,*] :count games'))->toStartWith('{1} ⟦')->toContain('|[2,*] ⟦')->toContain(':count')
        ->and(PseudoLocale::string('Read <b>this</b>'))->toContain('<b>')->toContain('</b>')
        ->and(PseudoLocale::lines(['format' => ['time' => 'h:mm A'], 'x' => 'Go']))->toBe(['format' => ['time' => 'h:mm A'], 'x' => '⟦Ĝö⟧']);

    app()->setLocale('en-XA');
    expect(__('shell.nav.home'))->toBe('⟦Ĥöɱé⟧')
        ->and(trans_choice('shell.home.places', 3, ['count' => 3]))->toContain('3')->toStartWith('⟦')
        ->and(__('validation.required', ['attribute' => 'name']))->toStartWith('⟦');
});
