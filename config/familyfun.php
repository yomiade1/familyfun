<?php

// Fixed choices offered on the setup and steward screens.
return [

    // The four accent themes from the prototype: main colour and second colour.
    // The colours themselves live in public/app/app.css; these are for swatches.
    'accents' => [
        'sunrise' => ['#d8432a', '#f4b21f'],
        'savanna' => ['#1c7c4a', '#f4b21f'],
        'ocean' => ['#2261c9', '#19b3a6'],
        'berry' => ['#a42a86', '#f08a3c'],
    ],

    // The bundled avatars. Keys are stored; names are in lang/en/avatars.php.
    'avatars' => [
        'owl' => '🦉', 'elephant' => '🐘', 'giraffe' => '🦒', 'lion' => '🦁',
        'fox' => '🦊', 'bear' => '🐻', 'unicorn' => '🦄', 'parrot' => '🦜',
        'turtle' => '🐢', 'panda' => '🐼', 'koala' => '🐨', 'tiger' => '🐯',
        'rabbit' => '🐰', 'frog' => '🐸', 'penguin' => '🐧', 'butterfly' => '🦋',
        'whale' => '🐳', 'zebra' => '🦓', 'dove' => '🕊️', 'sunflower' => '🌻',
    ],

    'family_name_max' => 32,
    'person_name_max' => 40,
];
