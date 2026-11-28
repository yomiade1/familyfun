<?php

use App\Models\Person;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function setupForm(array $overrides = []): array
{
    return $overrides + [
        'family_name' => 'The Adeyemi Family',
        'accent' => 'ocean',
        'timezone' => 'Europe/London',
        'name' => 'Auntie Ada',
        'avatar' => 'giraffe',
        'pin' => '2468',
        'pin_confirmation' => '2468',
    ];
}

it('sends every route of a fresh install to /setup', function (string $path) {
    $this->get($path)->assertRedirect('/setup');
})->with(['/', '/home', '/play', '/village', '/studio', '/league', '/steward', '/steward/settings', '/platform', '/classic', '/classic/index.html', '/ark.html', '/no-such-page']);

it('still answers the health check before setup', function () {
    $this->get('/up')->assertOk();
});

it('shows the setup form with every field', function () {
    $html = $this->get('/setup')->assertOk()->getContent();

    expect($html)
        ->toContain('name="family_name"')
        ->toContain('name="accent" value="sunrise"')
        ->toContain('name="accent" value="savanna"')
        ->toContain('name="accent" value="ocean"')
        ->toContain('name="accent" value="berry"')
        ->toContain('<option value="Africa/Lagos"')
        ->toContain('name="name"')
        ->toContain('name="avatar" value="owl"')
        ->toContain('name="pin"')
        ->toContain('name="pin_confirmation"');
});

it('finishes setup: saves the family, makes the steward and signs them in', function () {
    $this->post('/setup', setupForm())->assertRedirect('/home');

    $settings = app(Settings::class);
    $settings->flush();
    expect($settings->setupComplete())->toBeTrue()
        ->and($settings->familyName())->toBe('The Adeyemi Family')
        ->and($settings->accent())->toBe('ocean')
        ->and($settings->timezone())->toBe('Europe/London');

    $steward = Person::sole();
    expect($steward->name)->toBe('Auntie Ada')
        ->and($steward->avatar)->toBe('giraffe')
        ->and($steward->role)->toBe(Person::STEWARD)
        ->and($steward->pin_hash)->not->toBe('2468')
        ->and(Hash::check('2468', $steward->pin_hash))->toBeTrue();

    $this->assertAuthenticatedAs($steward);
    $this->get('/home')->assertOk()->assertSee('Auntie Ada');
});

it('returns 404 for /setup once setup is complete', function () {
    $this->post('/setup', setupForm())->assertRedirect('/home');

    $this->get('/setup')->assertNotFound();
    $this->post('/setup', setupForm(['name' => 'Someone Else']))->assertNotFound();
    expect(Person::count())->toBe(1);

    auth()->logout();
    $this->get('/setup')->assertNotFound();
});

it('rejects setup details that are missing or wrong', function (array $bad, string $field) {
    $this->from('/setup')->post('/setup', setupForm($bad))
        ->assertRedirect('/setup')
        ->assertSessionHasErrors($field);

    expect(Person::count())->toBe(0)
        ->and(app(Settings::class)->setupComplete())->toBeFalse();
})->with([
    'no family name' => [['family_name' => '  '], 'family_name'],
    'family name too long' => [['family_name' => str_repeat('a', 33)], 'family_name'],
    'unknown accent' => [['accent' => 'neon'], 'accent'],
    'unknown time zone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
    'no name' => [['name' => ''], 'name'],
    'unknown avatar' => [['avatar' => 'dragon'], 'avatar'],
    'PIN too short' => [['pin' => '123', 'pin_confirmation' => '123'], 'pin'],
    'PIN too long' => [['pin' => '1234567', 'pin_confirmation' => '1234567'], 'pin'],
    'PIN not digits' => [['pin' => 'abcd', 'pin_confirmation' => 'abcd'], 'pin'],
    'PINs differ' => [['pin_confirmation' => '1357'], 'pin'],
]);

it('shows errors on the form with the fields marked', function () {
    $this->followingRedirects()->from('/setup')->post('/setup', setupForm(['pin' => '1']))
        ->assertOk()
        ->assertSee('The PIN must be 4 to 6 digits.')
        ->assertSee('aria-invalid=true aria-describedby=pin-error', false);
});
