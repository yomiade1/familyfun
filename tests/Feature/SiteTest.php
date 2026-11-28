<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

// Milestone 2: a fresh install sends every route to /setup, so these
// Milestone 1 checks run on an install that has finished setup.
beforeEach(function () {
    $this->steward = completeSetup();
});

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
        // Milestone 2 rebuilt this page on the platform stylesheet, which carries the font.
        ->toContain('href="/app/app.css?v=')
        // Milestone 3: the prototype at /platform needs sign-in, so signed-out
        // visitors get no links to it; signed-in family do.
        ->not->toContain('href="/platform')
        ->not->toContain('../../public/classic/')
        ->not->toContain('href="index.html"')
        ->not->toContain('platform.html');

    expect($this->actingAs($this->steward)->get('/')->getContent())->toContain('href="/platform#/play"');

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
    // Milestone 3: no route but /, /setup, invitation links and /up is open signed out.
    $this->get('/platform')->assertRedirect('/');

    $html = $this->actingAs($this->steward)->get('/platform')->assertOk()->getContent();

    expect($html)
        ->toContain("'/classic/ark.html'")
        ->toContain('href="/"')
        ->not->toContain('../../public/classic/');
});

it('sends the games\' "All games" link back to the Play screen', function () {
    // Milestone 4: "The game pages' own 'All games' links return to the Play screen."
    $this->get('/classic/index.html')->assertRedirect('/play');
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
