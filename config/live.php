<?php

// The live quiz (Milestone 6). Times are in milliseconds unless named.
// Kept apart from config/familyfun.php, which scripts/verify-quotes reads
// without starting Laravel (so it may not call env()).
return [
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

];
