<?php

namespace App\Providers;

use App\Models\Person;
use App\Support\GameNights;
use App\Support\Languages;
use App\Support\PseudoLoader;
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
        $this->app->singleton(Languages::class);
        // The pseudo-locale (Milestone 12) is made from English as it loads.
        $this->app->extend('translation.loader', fn ($loader) => new PseudoLoader($loader));
    }

    public function boot(): void
    {
        // The steward's sermon library upload (the whole library archive) is
        // far larger than Livewire's usual 12 MB limit for uploads.
        config([
            'livewire.temporary_file_upload.rules' => ['required', 'file', 'max:307200'],
            'livewire.temporary_file_upload.max_upload_time' => 30,
        ]);

        // PIN tries from one network address, on top of the per-person lockout (App\Support\PinLock).
        RateLimiter::for('pin', fn (Request $request) => Limit::perMinute(20)->by('pin|'.$request->ip()));
        // Opening and using invitation links: stops anyone guessing links.
        RateLimiter::for('invite', fn (Request $request) => Limit::perMinute(60)->by('invite|'.$request->ip()));

        // The live quiz: polling every three seconds, answers and the host's taps, per person.
        RateLimiter::for('live', fn (Request $request) => Limit::perMinute(240)->by('live|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        // Who may listen on which socket channel (the live quiz, Milestone 6).
        require base_path('routes/channels.php');

        View::composer('*', function ($view) {
            if (! array_key_exists('settings', $view->getData())) {
                $view->with('settings', app(Settings::class));
            }
        });

        // The game-night reminder banner (Milestone 7), on every family page.
        View::composer('layouts.app', function ($view) {
            $me = auth()->user();
            $offline = (bool) ($view->getData()['offline'] ?? false);
            $view->with('nightBanner', $me instanceof Person && ! $offline ? app(GameNights::class)->banner($me) : null);
        });
    }
}
