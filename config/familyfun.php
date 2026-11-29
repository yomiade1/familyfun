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

    // The sermon library (docs/BUILD-PLAN.md, section 4): the catalogue is
    // bundled in database/data/sermon-library/; the full text is installed
    // by a steward, from an uploaded archive or by one download of this
    // exact commit.
    'sermon_library' => [
        'repository' => 'philipatosam/bro-william-branham-sermon-library',
        'commit' => 'ea2da9673e9418798bcce80e4fa1420045ebdba5',
        'download' => 'https://codeload.github.com/philipatosam/bro-william-branham-sermon-library/zip/ea2da9673e9418798bcce80e4fa1420045ebdba5',
        'raw' => 'https://raw.githubusercontent.com/philipatosam/bro-william-branham-sermon-library/ea2da9673e9418798bcce80e4fa1420045ebdba5/output/',
    ],

    // The Table, for grown-ups to look things up. Only a plain link; nothing
    // is ever fetched from it.
    'table_url' => 'https://table.branham.org',

    // Quiz packs (Milestone 5).
    'covers' => ['📖', '🕊️', '🌅', '🎲', '💛', '🌍', '🎵', '🔬', '🦁', '🎂', '⭐', '🌈', '🐟', '🏡', '🔢', '🌿',
        '🏜️', '🎺', '🐑', '🔥', '⛵', '🗺️', '🏛️', '📚', '🦋', '🚗', '🪵', '🇫🇮', '🎣', '🐿️', '🌵'],
    'seconds' => [10, 15, 20, 30],
    'pack_title_max' => 50,
    'pack_description_max' => 160,
    'question_max' => 120,
    'answer_max' => 60,
    'questions_max' => 30,
    'flag_reason_max' => 200,

    // The live quiz (Milestone 6). Times are in milliseconds unless named.
    'live' => [
        'code_hours' => 2,          // a code expires two hours after the game was made
        'prune_hours' => 24,        // finished games are removed after a day
        'grace_ms' => 8000,         // fair timing: how late a plausible answer may arrive
        'host_absent_ms' => 30000,  // the server advances when the host has been away this long
        'auto_step_ms' => 8000,     // ... showing each answer and scoreboard at least this long
        'countdown_ms' => 3000,     // "3, 2, 1" before the first question
        'read_ms' => 2000,          // the question on its own before its answers
        'connected_ms' => 25000,    // a player not heard from for this long counts as away
        'poll_ms' => 3000,          // how often a player without the socket asks for the state
        'keepalive_ms' => 10000,    // how often a player with the socket says they are still there
        'board_size' => 10,         // players on the scoreboard
        'min_players' => 2,
        'reactions' => ['👏', '😂', '🔥', '❤️', '😮'],
        // Where browsers open the socket. Empty: the same domain, at /live-socket
        // (docker/nginx.conf passes it to Reverb). The browser tests set it.
        'socket_url' => env('LIVE_SOCKET_URL'),
    ],

    'family_name_max' => 32,
    'person_name_max' => 40,
];
