<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\View\View;

/** The public landing page at "/". */
class LandingController
{
    public function __invoke(Settings $settings): View
    {
        return view('landing', [
            'settings' => $settings,
            // Homes arrive in Milestone 3; until then the globe shows no cities.
            'places' => [],
        ]);
    }
}
