<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signing in and out, and who may be chosen on "Who's playing?".
 *
 * - Adults and stewards sign in with their PIN on a browser that remembers
 *   them (or by an invitation link, which remembers the browser).
 * - A child is chosen with a tap, but only while their guardian, or a
 *   brother or sister under the same guardian, is signed in on the browser.
 */
class SignIn
{
    public function __construct(private Devices $devices) {}

    public function grownUp(Request $request, Person $person): void
    {
        $this->login($request, $person);
        $this->devices->remember($request, $person);
    }

    public function child(Request $request, Person $child): void
    {
        $this->login($request, $child);
    }

    /** Signs out on this browser only. The browser stays remembered. */
    public function out(Request $request): void
    {
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    /** True when the person signed in now may hand this browser to the child without a PIN. */
    public static function canTapChild(?Person $current, Person $child): bool
    {
        if (! $current || ! $current->active || ! $child->isChild() || ! $child->active || $child->guardian_id === null) {
            return false;
        }

        $guardian = $child->guardian;
        if (! $guardian || ! $guardian->active || ! $guardian->isGrownUp()) {
            return false;
        }

        return $current->id === $guardian->id
            || ($current->isChild() && $current->guardian_id === $guardian->id);
    }

    /** Where a signed-out visitor goes: "Who's playing?" on a remembered browser, otherwise the landing page. */
    public function guestUrl(Request $request): string
    {
        return $this->devices->people($request)->isNotEmpty() ? '/who' : '/';
    }

    private function login(Request $request, Person $person): void
    {
        Auth::guard('web')->login($person, remember: true);
        $request->session()->regenerate();
    }
}
