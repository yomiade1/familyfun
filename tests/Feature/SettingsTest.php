<?php

use App\Models\Setting;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('has sensible defaults before anything is set', function () {
    $s = app(Settings::class);

    expect($s->familyName())->toBe('Our Family')
        ->and($s->hasFamilyName())->toBeFalse()
        ->and($s->accent())->toBe('sunrise')
        ->and($s->timezone())->toBe('UTC')
        ->and($s->dataSaverDefault())->toBeFalse()
        ->and($s->setupComplete())->toBeFalse();
});

it('stores typed values and reads them back', function () {
    app(Settings::class)->set([
        'family_name' => 'The Okafor Family',
        'accent' => 'berry',
        'timezone' => 'America/Vancouver',
        'data_saver_default' => true,
        'setup_complete' => true,
    ]);

    $fresh = new Settings;
    expect($fresh->familyName())->toBe('The Okafor Family')
        ->and($fresh->accent())->toBe('berry')
        ->and($fresh->accentColour())->toBe('#a42a86')
        ->and($fresh->timezone())->toBe('America/Vancouver')
        ->and($fresh->dataSaverDefault())->toBeTrue()
        ->and($fresh->setupComplete())->toBeTrue()
        ->and(Setting::find('data_saver_default')->value)->toBe('true');
});

it('reads from the cache, not the database, once loaded', function () {
    app(Settings::class)->set(['family_name' => 'Cached']);
    (new Settings)->all();

    DB::enableQueryLog();
    expect((new Settings)->familyName())->toBe('Cached');
    expect(DB::getQueryLog())->toBeEmpty();
});

it('forgets the cache when a setting changes', function () {
    $a = new Settings;
    $a->set(['family_name' => 'First']);
    expect((new Settings)->familyName())->toBe('First');

    (new Settings)->set(['family_name' => 'Second']);
    expect((new Settings)->familyName())->toBe('Second');
});

it('falls back to defaults for values that are not allowed', function () {
    Setting::create(['key' => 'accent', 'value' => json_encode('neon')]);
    Setting::create(['key' => 'timezone', 'value' => json_encode('Mars/Olympus')]);

    expect((new Settings)->accent())->toBe('sunrise')
        ->and((new Settings)->timezone())->toBe('UTC');
});

it('refuses unknown setting keys', function () {
    app(Settings::class)->set(['colour_of_the_sky' => 'blue']);
})->throws(InvalidArgumentException::class);
