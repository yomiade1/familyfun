<?php

// Broadcasting (Milestone 6). The live quiz sends its state changes through
// Laravel Reverb, which runs inside the same Docker image. The app talks to
// Reverb on 127.0.0.1; browsers reach it through the same domain at
// /live-socket/ (docker/nginx.conf). Every live feature also works by
// polling, so "null" (no socket at all) is a working setting.
return [

    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [

        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY', 'familyfun'),
            'secret' => env('REVERB_APP_SECRET', ''),
            'app_id' => env('REVERB_APP_ID', 'familyfun'),
            'options' => [
                'host' => env('REVERB_HOST', '127.0.0.1'),
                'port' => env('REVERB_PORT', 8080),
                'scheme' => env('REVERB_SCHEME', 'http'),
                'useTLS' => env('REVERB_SCHEME', 'http') === 'https',
                // A game never waits long for the socket: polling covers it.
                'timeout' => 2,
            ],
            'client_options' => [
                'timeout' => 2,
                'connect_timeout' => 1,
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
