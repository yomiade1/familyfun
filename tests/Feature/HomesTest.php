<?php

use App\Models\Home;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('puts each active home\'s city on the landing page globe and clocks, in order', function () {
    completeSetup();
    Home::factory()->create(['name' => 'Grandma’s house', 'city' => 'Ibadan', 'latitude' => 7.38, 'longitude' => 3.95, 'timezone' => 'Africa/Lagos', 'sort_order' => 2]);
    Home::factory()->create(['name' => 'The London flat', 'city' => 'London', 'latitude' => 51.51, 'longitude' => -0.13, 'timezone' => 'Europe/London', 'sort_order' => 1]);
    Home::factory()->create(['name' => 'Gone', 'city' => 'Accra', 'active' => false]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('"places":[{"name":"London","lat":51.51,"lon":-0.13,"tz":"Europe\/London"},{"name":"Ibadan","lat":7.38,"lon":3.95,"tz":"Africa\/Lagos"}]')
        ->toContain('id="clocks"')
        ->toContain('London, Ibadan')
        ->not->toContain('Accra')
        // Home names are for the family; the landing page is public.
        ->not->toContain('Grandma’s house')
        ->not->toContain('The London flat');
});
