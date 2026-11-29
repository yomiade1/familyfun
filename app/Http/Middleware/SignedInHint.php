<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tells the classic games' shared script (public/classic/scores.js) whether
 * someone is signed in on this browser, with a cookie that says only "1".
 * The script reports a finished game only when it is there, so a signed-out
 * visitor's games send nothing at all. It is not a sign-in: the report
 * itself is checked like any other request.
 */
class SignedInHint
{
    public const COOKIE = 'ff_in';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $signedIn = $request->user() !== null;
        $has = $request->cookies->has(self::COOKIE);
        if ($signedIn) {
            // Renewed on every page, so it lasts as long as the session does.
            $response->headers->setCookie(Cookie::create(self::COOKIE, '1', now()->addMinutes((int) config('session.lifetime')),
                '/', null, $request->isSecure() ? true : null, false, false, Cookie::SAMESITE_LAX));
        } elseif ($has) {
            $response->headers->setCookie(Cookie::create(self::COOKIE, '', 1, '/', null, null, false, false, Cookie::SAMESITE_LAX));
        }

        return $response;
    }
}
