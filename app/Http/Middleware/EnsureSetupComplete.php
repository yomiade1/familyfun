<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until first-run setup is finished, every route leads to /setup. Afterwards
 * /setup no longer exists.
 */
class EnsureSetupComplete
{
    public function __construct(private Settings $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $onSetup = $request->routeIs('setup', 'setup.store');

        if ($this->settings->setupComplete()) {
            abort_if($onSetup, 404);

            return $next($request);
        }

        if ($onSetup || $request->is('up')) {
            return $next($request);
        }

        return redirect()->route('setup');
    }
}
