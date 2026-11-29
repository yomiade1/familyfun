<?php

// Offline and the installable app (Milestone 12).
return [
    'manifest_description' => ':family’s own space to play and learn together.',
    'title' => 'You are offline',
    'eyebrow' => 'No connection',
    // What the page asked for needs the network; the page picks the line for it.
    'needs' => [
        'default' => 'This page has not been opened on this device yet, so it cannot be shown without a connection.',
        'live' => 'Live games need a connection, so everyone sees the same question at the same time.',
        'village' => 'The Village needs a connection to show who is there.',
        'studio' => 'The Studio needs a connection so nothing you write is lost.',
        'steward' => 'The steward screens need a connection.',
        'nights' => 'Planning a game night needs a connection.',
    ],
    'still' => 'What still works',
    'still_games' => 'Games you have opened before play without a connection.',
    'still_practice' => 'Quizzes you have practised before can be practised again.',
    'still_scores' => 'Scores from games finished offline are kept and sent when the connection returns.',
    'to_play' => 'Go to Play',
    'retry' => 'Try again',
    // The note at the top of family pages.
    'note' => 'You are offline. Games and quizzes you have opened still work.',
    'back_online' => 'Back online.',
    'saved_copy' => 'The connection is slow, so this is the copy saved at :time.',
    'saved_refresh' => 'Show the newest',
    // Practice without a connection.
    'practice_offline' => 'Practising offline: your answers are checked on this device.',
];
