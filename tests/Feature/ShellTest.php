<?php

use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

it('sends signed-out visitors from the family space to the landing page', function (string $path) {
    completeSetup();

    $this->get($path)->assertRedirect('/');
})->with(['/home', '/play', '/village', '/studio', '/league']);

it('shows the shell with all five navigation entries', function () {
    $steward = completeSetup();
    $html = $this->actingAs($steward)->get('/home')->assertOk()->getContent();

    foreach (['/home' => 'Home', '/play' => 'Play', '/village' => 'Village', '/studio' => 'Studio', '/league' => 'League'] as $href => $label) {
        expect($html)->toMatch('#<a href="'.$href.'"[^>]*>.*?'.$label.'</a>#s');
    }
    expect($html)
        ->toContain('<a href="/home"  aria-current="page" >')
        ->toContain('class="skip" href="#view"')
        ->toContain('id="say" class="sr-only" aria-live="assertive"')
        ->toContain('id="toasts" role="status" aria-live="polite"')
        ->toContain('<nav class="nav" aria-label="Main">')
        ->toContain('Good ')
        ->toContain('Auntie Ada')
        ->toContain('🦒');
});

it('shows no coming-soon panel now every screen is built', function (string $screen) {
    $steward = completeSetup();

    $this->actingAs($steward)->get("/$screen")->assertOk()
        ->assertDontSee('Coming soon')
        ->assertSee('<a href="/'.$screen.'"  aria-current="page" >', false);
})->with([
    // Milestone 4 built the Play screen (tests/Feature/GameLibraryTest.php),
    // Milestone 5 the Studio (tests/Feature/StudioTest.php), Milestone 8
    // the League (tests/Feature/LeagueTest.php) and Milestone 9 the Village
    // (tests/Feature/VillageTest.php), the last of the "coming soon" screens.
    'village', 'studio', 'league', 'play',
]);

it('shows the steward link only to stewards', function () {
    completeSetup();
    $adult = Person::factory()->create();

    $this->actingAs($adult)->get('/home')->assertOk()->assertDontSee('href="/steward"', false);
});

it('greets by the time of day in the family time zone', function () {
    $steward = completeSetup(['timezone' => 'Africa/Lagos']);

    $this->travelTo(Carbon::parse('2026-11-28 07:30', 'Africa/Lagos'));
    $this->actingAs($steward)->get('/home')->assertSee('Good morning, Auntie Ada');

    $this->travelTo(Carbon::parse('2026-11-28 20:00', 'Africa/Lagos'));
    $this->actingAs($steward)->get('/home')->assertSee('Good evening, Auntie Ada');
});

it('shows a welcome toast after setup', function () {
    $this->post('/setup', [
        'family_name' => 'The Adeyemi Family', 'accent' => 'sunrise', 'timezone' => 'UTC',
        'name' => 'Ada', 'avatar' => 'owl', 'pin' => '1234', 'pin_confirmation' => '1234',
    ]);

    $this->get('/home')->assertSee('Welcome! The Adeyemi Family is set up.');
});
