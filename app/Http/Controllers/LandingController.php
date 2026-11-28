<?php

namespace App\Http\Controllers;

use App\Models\Home;
use App\Support\Settings;
use Illuminate\View\View;

/** The public landing page at "/". */
class LandingController
{
    public function __invoke(Settings $settings): View
    {
        return view('landing', [
            'settings' => $settings,
            // The globe and clocks: each active home's city, position and time zone.
            'places' => Home::places(),
        ]);
    }
}
