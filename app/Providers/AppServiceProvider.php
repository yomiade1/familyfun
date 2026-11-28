<?php

namespace App\Providers;

use App\Support\Settings;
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
        View::composer('*', function ($view) {
            if (! array_key_exists('settings', $view->getData())) {
                $view->with('settings', app(Settings::class));
            }
        });
    }
}
