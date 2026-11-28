<?php

use App\Filament\Pages\Settings as SettingsPage;
use App\Models\Person;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('keeps signed-out visitors out of the steward screens', function () {
    completeSetup();

    $this->get('/steward/settings')->assertRedirect('/');
});

it('keeps people who are not stewards out of the steward screens', function () {
    completeSetup();
    $adult = Person::factory()->create();

    $this->actingAs($adult)->get('/steward/settings')->assertForbidden();
});

it('shows the settings page to a steward', function () {
    $steward = completeSetup();

    $this->actingAs($steward)->get('/steward')->assertRedirect('/steward/settings');
    $this->actingAs($steward)->get('/steward/settings')->assertOk()
        ->assertSee('Family name')
        ->assertSee('Main time zone')
        ->assertSee('Data saver on by default')
        ->assertSee('The Adeyemi Family');
});

it('loads nothing from other hosts on the steward screens', function () {
    $steward = completeSetup();
    $html = $this->actingAs($steward)->get('/steward/settings')->getContent();

    preg_match_all('/(?:src|href)\s*=\s*["\']([^"\']+)["\']/i', $html, $refs);
    foreach ($refs[1] as $ref) {
        expect($ref)->toMatch('#^(/|\#|data:|https?://localhost(:\d+)?/|javascript:)#i');
    }
    expect($html)->not->toContain('ui-avatars.com')->not->toContain('fonts.bunny.net');
});

it('saves the family settings and the steward\'s own details', function () {
    $steward = completeSetup();
    $this->actingAs($steward);

    Livewire::test(SettingsPage::class)
        ->assertSet('data.family_name', 'The Adeyemi Family')
        ->set('data.family_name', 'The Okafor Family')
        ->set('data.accent', 'savanna')
        ->set('data.timezone', 'America/New_York')
        ->set('data.data_saver_default', true)
        ->set('data.name', 'Grandma Ruth')
        ->set('data.avatar', 'owl')
        ->set('data.pin', '97531')
        ->set('data.pin_confirmation', '97531')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect('/steward/settings');

    $s = new Settings;
    expect($s->familyName())->toBe('The Okafor Family')
        ->and($s->accent())->toBe('savanna')
        ->and($s->timezone())->toBe('America/New_York')
        ->and($s->dataSaverDefault())->toBeTrue();

    $steward->refresh();
    expect($steward->name)->toBe('Grandma Ruth')
        ->and($steward->avatar)->toBe('owl')
        ->and(Hash::check('97531', $steward->pin_hash))->toBeTrue();
});

it('keeps the PIN when the PIN field is left empty', function () {
    $steward = completeSetup();
    $old = $steward->pin_hash;
    $this->actingAs($steward);

    Livewire::test(SettingsPage::class)->set('data.family_name', 'Renamed')->call('save')->assertHasNoErrors();

    expect($steward->refresh()->pin_hash)->toBe($old);
});

it('rejects bad settings', function (string $field, mixed $value) {
    $this->actingAs(completeSetup());

    Livewire::test(SettingsPage::class)->set("data.$field", $value)->call('save')->assertHasErrors("data.$field");

    expect((new Settings)->familyName())->toBe('The Adeyemi Family');
})->with([
    ['family_name', ''],
    ['family_name', str_repeat('a', 33)],
    ['accent', 'neon'],
    ['timezone', 'Mars/Olympus'],
    ['avatar', 'dragon'],
    ['pin', '12'],
]);

it('changes the family name and accent on every page at the next load', function () {
    $steward = completeSetup();
    $this->actingAs($steward);

    Livewire::test(SettingsPage::class)
        ->set('data.family_name', 'The Okafor Family')
        ->set('data.accent', 'berry')
        ->call('save');

    foreach (['/', '/home', '/play', '/village', '/studio', '/league'] as $page) {
        $this->get($page)->assertOk()
            ->assertSee('The Okafor Family')
            ->assertDontSee('The Adeyemi Family')
            ->assertSee('data-accent="berry"', false);
    }
    $this->get('/steward/settings')->assertSee('The Okafor Family')->assertSee('--primary-500', false);
});
