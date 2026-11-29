<?php

// Demo mode (Milestone 13): the sample family from the design prototype
// (docs/prototype/platform.html, CITIES and PEOPLE), for presentations.
// Names, pictures, cities and ages are the prototype's. The prototype gives
// children no guardian; each is given the grown-up named here. `points` is
// the prototype's league total, made here from finished classic games.
return [
    'homes' => [
        'lagos' => ['city' => 'Lagos', 'lat' => 6.45, 'lon' => 3.4, 'tz' => 'Africa/Lagos', 'roof' => '#d8432a'],
        'abuja' => ['city' => 'Abuja', 'lat' => 9.06, 'lon' => 7.49, 'tz' => 'Africa/Lagos', 'roof' => '#17803f'],
        'accra' => ['city' => 'Accra', 'lat' => 5.6, 'lon' => -0.19, 'tz' => 'Africa/Accra', 'roof' => '#a42a86'],
        'london' => ['city' => 'London', 'lat' => 51.5, 'lon' => -0.12, 'tz' => 'Europe/London', 'roof' => '#2261c9'],
        'manchester' => ['city' => 'Manchester', 'lat' => 53.48, 'lon' => -2.24, 'tz' => 'Europe/London', 'roof' => '#7a4bc2'],
        'virginia' => ['city' => 'Virginia', 'lat' => 37.54, 'lon' => -77.43, 'tz' => 'America/New_York', 'roof' => '#c93a22'],
        'maryland' => ['city' => 'Maryland', 'lat' => 39.29, 'lon' => -76.61, 'tz' => 'America/New_York', 'roof' => '#e08a00'],
        'vancouver' => ['city' => 'Vancouver', 'lat' => 49.28, 'lon' => -123.12, 'tz' => 'America/Vancouver', 'roof' => '#19a08f'],
        'ibadan' => ['city' => 'Ibadan', 'lat' => 7.38, 'lon' => 3.95, 'tz' => 'Africa/Lagos', 'roof' => '#b5651d'],
        'epe' => ['city' => 'Epe', 'lat' => 6.58, 'lon' => 3.98, 'tz' => 'Africa/Lagos', 'roof' => '#2f8f9d'],
    ],
    'people' => [
        'ruth' => ['name' => 'Grandma Ruth', 'avatar' => 'owl', 'home' => 'ibadan', 'points' => 1840],
        'sam' => ['name' => 'Grandpa Sam', 'avatar' => 'elephant', 'home' => 'epe', 'points' => 1610],
        'ada' => ['name' => 'Auntie Ada', 'avatar' => 'giraffe', 'home' => 'abuja', 'points' => 1320],
        'tobi' => ['name' => 'Uncle Tobi', 'avatar' => 'lion', 'home' => 'lagos', 'points' => 1490],
        'dayo' => ['name' => 'Uncle Dayo', 'avatar' => 'bear', 'home' => 'manchester', 'points' => 1275],
        'ngozi' => ['name' => 'Auntie Ngozi', 'avatar' => 'parrot', 'home' => 'virginia', 'points' => 1730],
        'kemi' => ['name' => 'Kemi', 'avatar' => 'fox', 'home' => 'london', 'points' => 2105, 'age' => 14, 'guardian' => 'dayo'],
        'zara' => ['name' => 'Zara', 'avatar' => 'unicorn', 'home' => 'maryland', 'points' => 1980, 'age' => 8, 'guardian' => 'ngozi'],
        'eli' => ['name' => 'Eli', 'avatar' => 'turtle', 'home' => 'vancouver', 'points' => 940, 'age' => 6, 'guardian' => 'ngozi'],
        'maya' => ['name' => 'Maya', 'avatar' => 'panda', 'home' => 'accra', 'points' => 2040, 'age' => 11, 'guardian' => 'ada'],
    ],
    // Ready-made notes (the Village's default phrases) and knocks: from, to.
    'notes' => [
        ['from' => 'zara', 'to' => 'ibadan', 'phrase' => 'miss'],
        ['from' => 'eli', 'to' => 'epe', 'phrase' => 'hello'],
        ['from' => 'maya', 'to' => 'london', 'phrase' => 'play'],
        ['from' => 'kemi', 'to' => 'accra', 'phrase' => 'soon'],
        ['from' => 'tobi', 'to' => 'ibadan', 'knock' => true],
        ['from' => 'ruth', 'to' => 'maryland', 'knock' => true],
    ],
    // A weekly game night, Saturdays at 7 pm in Lagos, planned by Grandma Ruth.
    'night' => ['by' => 'ruth', 'weekday' => 6, 'time' => '19:00', 'tz' => 'Africa/Lagos'],
];
