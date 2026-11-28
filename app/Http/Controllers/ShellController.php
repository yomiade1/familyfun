<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** The family space's screens. Those not built yet show a "coming soon" panel. */
class ShellController
{
    public const SCREENS = ['home', 'play', 'village', 'studio', 'league'];

    private const PICTURES = ['home' => '🏠', 'play' => '🎲', 'village' => '🏡', 'studio' => '🪄', 'league' => '🏆'];

    public function home(Request $request, Settings $settings): View
    {
        $hour = Carbon::now($settings->timezone())->hour;
        $greeting = $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening');

        return view('shell.home', [
            'screen' => 'home',
            'greeting' => __("shell.greeting.$greeting", ['name' => $request->user()->name]),
            'picture' => self::PICTURES['home'],
        ]);
    }

    public function soon(string $screen): View
    {
        abort_unless(in_array($screen, self::SCREENS, true) && $screen !== 'home', 404);

        return view('shell.soon', ['screen' => $screen, 'picture' => self::PICTURES[$screen]]);
    }
}
