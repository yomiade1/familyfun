<?php

namespace App\Http\Controllers;

use App\Http\Requests\PinChoiceRequest;
use App\Models\Invitation;
use App\Support\Invitations;
use App\Support\SignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * An adult's personal invitation link. Opening it shows a short form for a
 * picture and a PIN; sending the form uses up the link, signs the adult in
 * and remembers the browser. Opening alone uses nothing, so a link preview in
 * a chat app does no harm.
 */
class InvitationController
{
    public function __construct(private Invitations $invitations) {}

    public function show(string $token): Response
    {
        $invitation = $this->usable($token);
        if (! $invitation) {
            return $this->invalid($token);
        }

        return response()->view('invite.show', ['person' => $invitation->person, 'token' => $token]);
    }

    public function accept(PinChoiceRequest $request, string $token, SignIn $signIn): RedirectResponse|Response
    {
        $data = $request->validated();

        $person = DB::transaction(function () use ($token, $data) {
            $invitation = Invitation::query()->where('token_hash', Invitations::hash($token))->lockForUpdate()->first();
            if (! $invitation || ! $invitation->isOpen() || ! $invitation->person->active || ! $invitation->person->isGrownUp()) {
                return null;
            }

            $invitation->forceFill(['used_at' => now()])->save();
            $person = $invitation->person;
            $person->forceFill([
                'avatar' => $data['avatar'],
                'pin_hash' => Hash::make($data['pin']),
                'pin_failures' => 0,
                'locked_until' => null,
            ])->save();

            return $person;
        });

        if (! $person) {
            return $this->invalid($token);
        }

        $signIn->grownUp($request, $person);

        return redirect()->route('home')->with('toast', __('invite.welcome_toast', ['name' => $person->name]));
    }

    private function usable(string $token): ?Invitation
    {
        $invitation = $this->invitations->find($token);

        return $invitation && $invitation->isOpen() && $invitation->person->active && $invitation->person->isGrownUp()
            ? $invitation
            : null;
    }

    /** The same friendly page for every link that cannot be used, so nothing is given away. */
    private function invalid(string $token): Response
    {
        $known = $this->invitations->find($token) !== null;

        return response()->view('invite.invalid', [], $known ? 410 : 404);
    }
}
