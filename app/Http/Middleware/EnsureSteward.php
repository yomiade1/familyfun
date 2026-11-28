<?php

namespace App\Http\Middleware;

use App\Models\Person;
use App\Support\SignIn;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The steward screens are for signed-in stewards only. */
class EnsureSteward
{
    public function __construct(private SignIn $signIn) {}

    public function handle(Request $request, Closure $next): Response
    {
        $person = $request->user();

        if ($person instanceof Person && ! $person->active) {
            $this->signIn->out($request);
            $person = null;
        }

        if (! $person instanceof Person) {
            return redirect()->guest(url($this->signIn->guestUrl($request)));
        }

        abort_unless($person->isSteward(), 403);

        return $next($request);
    }
}
