<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureSteward;
use App\Models\Person;
use App\Support\Devices;
use App\Support\Invitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;

uses(RefreshDatabase::class);

/*
 * Signed out, nothing but "/", "/setup", invitation links and "/up" can be
 * used. "Who's playing?" adds the sign-in screens on a browser that remembers
 * someone. Every other route declares the roles it needs.
 */

/** Routes open to signed-out visitors, and why. */
const OPEN_ROUTES = [
    'landing' => 'the public landing page',
    'setup' => 'first-run setup, gone once setup is done',
    'setup.store' => 'first-run setup',
    'invite' => 'invitation links',
    'invite.accept' => 'invitation links',
    'who' => 'sign-in on a remembered browser; sends anyone else to /',
    'who.pin' => 'sign-in on a remembered browser; 404 for anyone else',
    'who.choose' => 'sign-in on a remembered browser; 404 or 403 for anyone else',
];

/** Framework routes that serve no family page: Laravel's health check, redirects to the static games, Livewire's own scripts. */
function frameworkRoute(Route $route): bool
{
    return $route->uri() === 'up'
        || str_contains($route->getActionName(), 'RedirectController')
        || in_array($route->uri(), ['{page}.html', 'assets/{path}', '{fallbackPlaceholder}'], true)
        || preg_match('#^livewire-[0-9a-f]+/(livewire(\.csp)?(\.min)?\.js(\.map)?|(css|js)/\{component\}(\.global)?\.(css|js))$#', $route->uri()) === 1;
}

/** @return list<Route> */
function appRoutes(): array
{
    return array_values(array_filter(app('router')->getRoutes()->getRoutes(), fn (Route $r) => ! frameworkRoute($r)));
}

function exampleUri(Route $route): string
{
    return '/'.ltrim(preg_replace(['/\{token\}/', '/\{[a-zA-Z]+\??\}/'], [str_repeat('a', 48), '1'], $route->uri()), '/');
}

it('has every family route declare the roles it needs', function () {
    $missing = [];
    foreach (appRoutes() as $route) {
        if (array_key_exists((string) $route->getName(), OPEN_ROUTES)) {
            continue;
        }
        $middleware = app('router')->gatherRouteMiddleware($route);
        $declares = collect($middleware)->contains(fn ($m) => str_starts_with($m, EnsureRole::class.':') || $m === EnsureSteward::class);
        // Livewire's own endpoints check the component's page, and the
        // signed file routes check their signature.
        $own = str_contains($route->uri(), 'livewire-') || str_starts_with($route->uri(), 'storage/');
        if (! $declares && ! $own) {
            $missing[] = implode('|', $route->methods()).' '.$route->uri();
        }
    }

    expect($missing)->toBe([]);
});

it('opens nothing but /, invitation links and /up to a signed-out visitor', function () {
    completeSetup();
    Person::factory()->create();

    $open = [];
    foreach (appRoutes() as $route) {
        foreach (array_diff($route->methods(), ['HEAD', 'OPTIONS']) as $method) {
            $response = $this->call($method, exampleUri($route));
            $status = $response->status();
            if ($status >= 200 && $status < 300) {
                $open[] = "$method {$route->uri()}";
            }
            if ($response->isRedirect()) {
                expect(parse_url($response->headers->get('Location'), PHP_URL_PATH) ?? '/', "$method {$route->uri()}")
                    ->toBeIn(['/', '/setup', '/who']);
            }
        }
        $this->flushSession();
        app('auth')->forgetGuards();
    }

    expect($open)->toBe(['GET /']);
    $this->get('/up')->assertOk();
});

it('answers Filament\'s unused export and import downloads with a redirect or 404, never a server error', function () {
    $steward = completeSetup();

    foreach (['/filament/exports/1/download', '/filament/imports/1/failed-rows/download'] as $path) {
        $this->get($path)->assertRedirect('/');
        $this->actingAs($steward)->get($path)->assertNotFound();
        app('auth')->forgetGuards();
    }
});

it('opens an invitation link signed out, and nothing else with it', function () {
    completeSetup();
    $adult = Person::factory()->create();
    $url = app(Invitations::class)->create($adult);

    $this->get(parse_url($url, PHP_URL_PATH))->assertOk();
    foreach (['/home', '/play', '/children', '/platform', '/steward/settings', '/steward/people'] as $path) {
        expect($this->get($path)->status(), $path)->toBe(302);
    }
});

it('opens only the sign-in screens to a signed-out visitor on a remembered browser', function () {
    $steward = completeSetup();
    $token = rememberBrowser($steward);

    $open = [];
    foreach (appRoutes() as $route) {
        if (! in_array('GET', $route->methods(), true)) {
            continue;
        }
        $uri = str_replace('who/1', 'who/'.$steward->id, exampleUri($route));
        if ($this->withCookie(Devices::COOKIE, $token)->get($uri)->isOk()) {
            $open[] = $route->uri();
        }
    }

    expect($open)->toBe(['/', 'who', 'who/{person}']);
});

it('sends signed-out visitors from the steward screens to "Who\'s playing?" on a remembered browser', function () {
    $steward = completeSetup();
    $token = rememberBrowser($steward);

    $this->withCookie(Devices::COOKIE, $token)->get('/steward/people')->assertRedirect('/who');
    $this->withCookie(Devices::COOKIE, $token)->get('/home')->assertRedirect('/who');
});
