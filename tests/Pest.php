<?php

use App\Models\Device;
use App\Models\Person;
use App\Support\Devices;
use App\Support\Settings;
use Illuminate\Support\Str;
use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');

/**
 * Puts the install in the state first-run setup leaves it in: a family name,
 * an accent, a time zone and one steward. Returns the steward.
 *
 * @param  array<string, mixed>  $settings
 */
function completeSetup(array $settings = []): Person
{
    $steward = Person::factory()->steward()->create(['name' => 'Auntie Ada', 'avatar' => 'giraffe']);

    app(Settings::class)->set($settings + [
        'family_name' => 'The Adeyemi Family',
        'accent' => 'sunrise',
        'timezone' => 'Africa/Lagos',
        'setup_complete' => true,
    ]);

    return $steward;
}

/**
 * Remembers a browser for these grown-ups, as signing in on it does, and
 * returns the browser's token. Send it with
 * `$this->withCookie(Devices::COOKIE, $token)`.
 */
function rememberBrowser(Person ...$people): string
{
    $token = Str::random(40);
    foreach ($people as $person) {
        Device::query()->create(['person_id' => $person->id, 'token_hash' => Devices::hash($token), 'last_seen_at' => now()]);
    }

    return $token;
}
