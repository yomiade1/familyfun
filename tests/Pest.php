<?php

use App\Models\Person;
use App\Support\Settings;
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
