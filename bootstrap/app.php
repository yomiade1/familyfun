<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSetupComplete;
use App\Http\Middleware\PreloadStyles;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SignedInHint;
use App\Support\SignIn;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Coolify and most hosts put a proxy in front that handles HTTPS.
        $middleware->trustProxies(at: '*');
        // The content security policy and framing rules on every page (Milestone 13).
        $middleware->append(SecurityHeaders::class);
        // Until first-run setup is done, every page leads to /setup. Every
        // page speaks the language chosen on this browser (Milestone 12).
        $middleware->web(prepend: [SetLocale::class], append: [EnsureSetupComplete::class, SignedInHint::class, PreloadStyles::class]);
        // The classic games read this hint, which says only "1" (Milestone 8);
        // the language cookie holds only a language code.
        $middleware->encryptCookies(except: [SignedInHint::COOKIE, 'ff_lang']);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: EnsureSetupComplete::class);
        // Every family route declares its roles: role:steward,adult,child (App\Support\Role).
        $middleware->alias(['role' => EnsureRole::class]);
        // Signed-out visitors: "Who's playing?" on a remembered browser, else the landing page.
        $middleware->redirectGuestsTo(fn (Request $request) => app(SignIn::class)->guestUrl($request));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
