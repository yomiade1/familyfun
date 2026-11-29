<?php

namespace App\Http\Middleware;

use App\Support\Languages;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Number;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Speaks the language chosen on this browser (Milestone 12). Opening any page
 * with ?lang={code} chooses an installed language (the picker in the page
 * footer is a small form that does just that), remembers it on this browser
 * and returns to the same page without the ?lang. Dates and numbers follow
 * the language too.
 */
class SetLocale
{
    public function __construct(private Languages $languages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $cookie = (string) config('languages.cookie');
        $asked = $request->query('lang');
        if (is_string($asked) && $request->isMethod('GET') && $this->languages->supports($asked)) {
            $query = $request->query();
            unset($query['lang']);
            $to = $request->url().($query ? '?'.http_build_query($query) : '');

            return redirect($to)->withCookie(Cookie::create($cookie, $asked, now()->addDays((int) config('languages.cookie_days')),
                '/', null, $request->isSecure() ? true : null, true, false, Cookie::SAMESITE_LAX));
        }

        $locale = $this->languages->forRequest($request);
        app()->setLocale($locale);
        Carbon::setLocale($locale);
        Number::useLocale($locale);

        return $next($request);
    }
}
