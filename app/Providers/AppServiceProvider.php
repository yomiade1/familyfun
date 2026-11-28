<?php

namespace App\Providers;

use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One per request or job, so a long-running worker never keeps stale settings.
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        // PIN tries from one network address, on top of the per-person lockout (App\Support\PinLock).
        RateLimiter::for('pin', fn (Request $request) => Limit::perMinute(20)->by('pin|'.$request->ip()));
        // Opening and using invitation links: stops anyone guessing links.
        RateLimiter::for('invite', fn (Request $request) => Limit::perMinute(30)->by('invite|'.$request->ip()));

        View::composer('*', function ($view) {
            if (! array_key_exists('settings', $view->getData())) {
                $view->with('settings', app(Settings::class));
            }
        });
    }
}
