<?php

use App\Http\Controllers\PrototypePageController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

/** The 31 existing games, as listed on the three age pages and the landing page. */
function classicGames(): array
{
    return [
        'ark', 'bible', 'budget', 'charades', 'connect4', 'continent-corners',
        'cookie-mystery', 'count-toss', 'debate', 'dictionary', 'escape-box',
        'family-history', 'feely-bag', 'fermi', 'letter-hop', 'mock-trial',
        'multiplication-war', 'paper-bridge', 'pattern-train', 'pilgrim',
        'quiz-bowl', 'reporter', 'scavenger', 'science-lab', 'scramble',
        'secret-code', 'simon-says', 'sink-float', 'spymaster', 'story-chain',
        'who-am-i',
    ];
}

it('answers the health check at /up', function () {
    $this->get('/up')->assertOk();
});

it('runs the default migrations', function () {
    expect(Schema::hasTable('users'))->toBeTrue()
        ->and(Schema::hasTable('jobs'))->toBeTrue()
        ->and(Schema::hasTable('cache'))->toBeTrue()
        ->and(Schema::hasTable('sessions'))->toBeTrue();
});

it('has all 31 games, the age pages and shared files in public/classic', function () {
    expect(classicGames())->toHaveCount(31);
    foreach ([...classicGames(), 'ages-3-7', 'ages-8-12', 'ages-12-up', '404'] as $page) {
        expect(public_path("classic/{$page}.html"))->toBeFile();
    }
    foreach (['family.css', 'family.js', 'assets/fonts/nunito.css', 'assets/fonts/OFL.txt'] as $file) {
        expect(public_path("classic/{$file}"))->toBeFile();
    }
});

it('serves the prototype landing page at / with links into /classic/', function () {
    $html = $this->get('/')->assertOk()
        ->assertHeader('Content-Type', 'text/html; charset=UTF-8')
        ->getContent();

    expect($html)
        ->toContain('href="/classic/ark.html"')
        ->toContain('href="/classic/ages-8-12.html"')
        ->toContain('href="/classic/assets/fonts/nunito.css"')
        ->toContain('href="/platform#/play"')
        ->not->toContain('../../public/classic/')
        ->not->toContain('href="index.html"')
        ->not->toContain('platform.html');

    // Every local link on the page points at a file or route that exists.
    preg_match_all('/href="(\/classic\/[^"#]+)"/', $html, $links);
    expect($links[1])->not->toBeEmpty();
    foreach ($links[1] as $link) {
        expect(public_path(ltrim($link, '/')))->toBeFile();
    }
});

it('makes no requests to other hosts from the landing page', function () {
    $html = $this->get('/')->getContent();
    preg_match_all('/(?:src|href)\s*=\s*["\']([^"\']+)["\']/i', $html, $refs);

    foreach ($refs[1] as $ref) {
        expect($ref)->not->toMatch('#^(https?:)?//#i');
    }
});

it('serves the platform prototype at /platform', function () {
    $html = $this->get('/platform')->assertOk()->getContent();

    expect($html)
        ->toContain("'/classic/ark.html'")
        ->toContain('href="/"')
        ->not->toContain('../../public/classic/');
});

it('rewrites links between the prototype pages', function () {
    $html = <<<'HTML'
        <a href="index.html">x</a><a href="platform.html#/join">y</a>
        <script>location.href = 'platform.html#/join'; go('../../public/classic/ark.html')</script>
        <a href="other-index.html">z</a>
        HTML;

    expect(PrototypePageController::rewrite($html))
        ->toContain('<a href="/">x</a>')
        ->toContain('<a href="/platform#/join">y</a>')
        ->toContain("location.href = '/platform#/join'")
        ->toContain("go('/classic/ark.html')")
        ->toContain('href="other-index.html"');
});

it('sends the games\' "All games" link back to the landing page', function () {
    $this->get('/classic/index.html')->assertRedirect('/');
    $this->get('/classic')->assertRedirect('/');
});

it('redirects old static-site addresses to their new home', function () {
    $this->get('/ark.html')->assertStatus(301)->assertRedirect('/classic/ark.html');
    $this->get('/ages-3-7.html')->assertStatus(301)->assertRedirect('/classic/ages-3-7.html');
    $this->get('/index.html')->assertRedirect('/');
    $this->get('/platform.html')->assertRedirect('/platform');
    $this->get('/assets/fonts/nunito.css')->assertRedirect('/classic/assets/fonts/nunito.css');
    $this->get('/no-such-game.html')->assertNotFound();
    $this->get('/assets/../../.env')->assertNotFound();
});
