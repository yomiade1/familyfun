<?php

namespace App\Http\Controllers;

use App\Models\Home;
use App\Support\Devices;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The public landing page at "/". */
class LandingController
{
    public function __invoke(Request $request, Settings $settings, Devices $devices): View
    {
        return view('landing', [
            'settings' => $settings,
            // The globe and clocks: each active home's city, position and time zone.
            'places' => Home::places(),
            // The game-code box (Milestone 6): signed in, it joins at once;
            // signed out, it leads to "Who's playing?" on a browser that
            // remembers someone, and says how to get in anywhere else.
            'join' => $request->user() ? 'post' : ($devices->people($request)->isNotEmpty() ? 'get' : 'none'),
        ]);
    }
}
