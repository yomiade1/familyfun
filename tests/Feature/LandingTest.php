<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the family name and accent from settings', function () {
    completeSetup(['family_name' => 'The Mensah Family', 'accent' => 'ocean']);

    $this->get('/')->assertOk()
        ->assertSee('<html lang="en" data-accent="ocean"', false)
        ->assertSee('<small data-family>The Mensah Family</small>', false)
        ->assertSee('<title>The Mensah Family · Family Fun</title>', false);
});

it('has the prototype\'s sections and every game tile', function () {
    completeSetup();
    $html = $this->get('/')->getContent();

    expect($html)
        ->toContain('One family. Every time zone. <em>One game night.</em>')
        ->toContain('id="together"')
        ->toContain('Three shelves, one purpose')
        ->toContain('id="own"')
        ->toContain('class="weave"');
    foreach (['ark', 'charades', 'who-am-i', 'scramble', 'bible', 'pilgrim', 'ages-3-7', 'ages-8-12', 'ages-12-up', 'connect4'] as $slug) {
        expect($html)->toContain('<a class="game" href="/classic/'.$slug.'.html">');
    }
});

it('shows no cities on the globe until homes exist', function () {
    completeSetup();
    $html = $this->get('/')->getContent();

    expect($html)
        ->toContain('"places":[]')
        ->toContain('Family homes appear on it once a steward adds them.')
        ->not->toContain('id="clocks"')
        ->not->toContain('Lagos\', lat');
});

it('takes the data saver default from settings', function () {
    completeSetup(['data_saver_default' => true]);

    $this->get('/')->assertSee('data-lite-default="1"', false);
});
