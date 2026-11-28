<?php

namespace App\Http\Controllers;

use App\Http\Requests\SetupRequest;
use App\Models\Person;
use App\Support\Settings;
use App\Support\SignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/** First-run setup: the family's name, colours and time zone, and the first steward. */
class SetupController
{
    public function show(Settings $settings): View
    {
        return view('setup.show', [
            'settings' => $settings,
            'timezones' => timezone_identifiers_list(),
        ]);
    }

    public function store(SetupRequest $request, Settings $settings, SignIn $signIn): RedirectResponse
    {
        $data = $request->validated();

        $steward = DB::transaction(function () use ($data, $settings) {
            // Two people finishing setup at the same moment: only the first wins.
            abort_if(Person::query()->lockForUpdate()->exists(), 404);

            $steward = Person::query()->create([
                'name' => $data['name'],
                'avatar' => $data['avatar'],
                'role' => Person::STEWARD,
                'pin_hash' => Hash::make($data['pin']),
                'active' => true,
            ]);

            $settings->set([
                'family_name' => $data['family_name'],
                'accent' => $data['accent'],
                'timezone' => $data['timezone'],
                'setup_complete' => true,
            ]);

            return $steward;
        });

        // Signed in, and this browser remembers the steward for "Who's playing?".
        $signIn->grownUp($request, $steward);

        return redirect()->route('home')
            ->with('toast', __('shell.welcome_toast', ['family' => $settings->familyName()]));
    }
}
