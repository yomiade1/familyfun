<?php

// scripts/verify-quotes reads this file without starting Laravel, so it must
// not call env() or any other Laravel helper (settings that need one go in
// their own file, as config/live.php does).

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

    // Discover, the family encyclopedia (Milestone 10). Each shelf's topics;
    // their names are in lang/en/discover.php.
    'article_topics' => [
        'bible' => ['people', 'stories', 'places'],
        'message' => ['sermons', 'places', 'people'],
        'learning' => ['geography', 'science', 'numbers', 'history', 'language', 'nature'],
    ],
    'article_title_max' => 80,
    'article_summary_max' => 160,
    'article_body_max' => 6000,
    'article_passages_max' => 12,
    'article_place_max' => 60,
    'article_image_alt_max' => 140,
    // Pictures are made smaller on upload, so pages stay light.
    'article_image_upload_max_kb' => 8192,
    'article_image_side' => 800,
    'article_image_bytes' => 40960,

    'family_name_max' => 32,
    'person_name_max' => 40,
];
