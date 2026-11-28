<?php

namespace App\Http\Middleware;

use App\Models\Person;
use App\Support\SignIn;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every family route declares the roles that may use it, for example
 * `role:steward,adult` (see App\Support\Role). Signed-out visitors go to
 * "Who's playing?" on a remembered browser and to the landing page otherwise;
 * a person who has been deactivated is signed out; anyone else without one of
 * the roles gets 403.
 */
class EnsureRole
{
    public function __construct(private SignIn $signIn) {}

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $person = $request->user();

        if ($person instanceof Person && ! $person->active) {
            $this->signIn->out($request);
            $person = null;
        }

        if (! $person instanceof Person) {
            if ($request->expectsJson()) {
                abort(401);
            }

            return redirect()->guest($this->signIn->guestUrl($request));
        }

        abort_unless(in_array($person->role, $roles, true), 403);

        return $next($request);
    }
}
