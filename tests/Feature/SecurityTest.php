<?php

/*
 * Milestone 13's security review, checked: the content security policy and
 * framing rules on every page, cookies, rate limits on what signed-out
 * visitors can send, and content rule 6 (no request to any other host).
 * docs/SECURITY.md has the review itself.
 */

use App\Http\Middleware\SecurityHeaders;
use App\Models\Person;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

/** The directives of a policy, by name. */
function cspDirectives(string $policy): array
{
    $out = [];
    foreach (array_filter(array_map('trim', explode(';', $policy))) as $part) {
        $words = preg_split('/\s+/', $part);
        $out[array_shift($words)] = $words;
    }

    return $out;
}

/** This site's address as tests reach it (host and port). */
function thisHost(): string
{
    $url = parse_url((string) config('app.url'));

    return ($url['host'] ?? 'localhost').(isset($url['port']) ? ':'.$url['port'] : '');
}

/** A policy names only this site (and, for the socket, its own address). */
function onlyThisSite(string $policy, ?string $host = null): array
{
    $host ??= thisHost();
    $bad = [];
    foreach (cspDirectives($policy) as $name => $sources) {
        foreach ($sources as $source) {
            $ok = in_array($source, ["'self'", "'none'", "'unsafe-inline'", "'unsafe-eval'", 'data:', 'blob:'], true)
                || preg_match("/^'sha256-[A-Za-z0-9+\\/=]+'$/", $source)
                || ($name === 'connect-src' && in_array($source, ["ws://$host", "wss://$host"], true));
            if (! $ok) {
                $bad[] = "$name $source";
            }
        }
    }

    return $bad;
}

it('sends a policy naming only this site on every page, with each inline script hashed', function () {
    $steward = completeSetup();
    $this->seed(\Database\Seeders\GameSeeder::class);
    $pages = ['/', '/home', '/play', '/play/ark', '/league', '/village', '/discover', '/studio', '/credits', '/nights', '/offline',
        '/steward/settings', '/steward/backups', '/steward/health', '/steward/people', '/this-page-does-not-exist'];

    foreach ($pages as $uri) {
        $response = $this->actingAs($steward)->get($uri);
        $policy = (string) $response->headers->get('Content-Security-Policy');
        $d = cspDirectives($policy);

        expect($d['default-src'] ?? null)->toBe(["'self'"], $uri)
            ->and($d['object-src'] ?? null)->toBe(["'none'"], $uri)
            ->and($d['base-uri'] ?? null)->toBe(["'self'"], $uri)
            ->and($d['form-action'] ?? null)->toBe(["'self'"], $uri)
            ->and($d['frame-ancestors'] ?? null)->toBe(["'none'"], $uri)
            ->and($d['script-src'])->not->toContain("'unsafe-inline'");
        expect(onlyThisSite($policy))->toBe([], $uri);
        expect($response->headers->get('X-Frame-Options'))->toBe('DENY');

        // Every inline script on the page is allowed by its hash; nothing else is.
        $html = (string) $response->getContent();
        foreach (SecurityHeaders::inlineScripts($html) as $script) {
            expect($d['script-src'])->toContain("'sha256-".base64_encode(hash('sha256', $script, true))."'");
        }
        // Family pages run no eval; the steward screens' Livewire needs it.
        expect(in_array("'unsafe-eval'", $d['script-src'], true))->toBe(str_starts_with($uri, '/steward'), $uri);
    }
});

it('lets only this site frame the Bible and Message games', function () {
    $steward = completeSetup();
    $this->seed(\Database\Seeders\DatabaseSeeder::class);

    $response = $this->actingAs($steward)->get('/games/verse-builder')->assertOk();
    expect($response->headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
        ->and(cspDirectives($response->headers->get('Content-Security-Policy'))['frame-ancestors'])->toBe(["'self'"]);
});

it('allows the live socket at the address it is configured at, and no other', function () {
    $steward = completeSetup();
    config(['live.socket_url' => 'ws://127.0.0.1:8125']);

    $policy = $this->actingAs($steward)->get('/home')->headers->get('Content-Security-Policy');
    expect(cspDirectives($policy)['connect-src'])->toBe(["'self'", 'ws://'.thisHost(), 'wss://'.thisHost(), 'ws://127.0.0.1:8125']);
});

it('keeps the static files\' policies, in nginx and in the browser tests\' router, to this site', function () {
    $nginx = File::get(base_path('docker/headers.conf')).File::get(base_path('docker/headers-classic.conf'));
    preg_match_all('/Content-Security-Policy "([^"]+)"/', $nginx, $m);
    $router = File::get(base_path('tests/Browser/router.php'));
    preg_match_all('/Content-Security-Policy: ([^"]+)"/', $router, $r);

    expect($m[1])->toHaveCount(2)->and(collect($r[1])->sort()->values()->all())->toBe(collect($m[1])->sort()->values()->all());
    foreach ($m[1] as $policy) {
        expect(cspDirectives($policy)['default-src'])->toBe(["'self'"]);
        expect(onlyThisSite($policy))->toBe([]);
    }
    // Pages Laravel draws get theirs from the app, not from nginx.
    expect(File::get(base_path('docker/nginx.conf')))->toMatch('#location = /index.php \{\s*include /etc/nginx/familyfun-headers-base.conf;#');
});

it('makes session cookies secure on an https site, unreadable by scripts and same-site', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.same_site'))->toBe('lax');

    $config = fn (string $url) => (function () use ($url) {
        $saved = [$_SERVER['APP_URL'] ?? null, $_ENV['APP_URL'] ?? null];
        $_SERVER['APP_URL'] = $_ENV['APP_URL'] = $url;
        try {
            return (require base_path('config/session.php'))['secure'];
        } finally {
            [$_SERVER['APP_URL'], $_ENV['APP_URL']] = $saved;
        }
    })();
    expect($config('https://games.example.com'))->toBeTrue()
        ->and($config('http://localhost'))->toBeNull();
});

it('limits how often a signed-out visitor can send anything', function () {
    $open = [];
    foreach (app('router')->getRoutes()->getRoutes() as $route) {
        /** @var Route $route */
        if (! array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            continue;
        }
        $middleware = app('router')->gatherRouteMiddleware($route);
        $signedIn = collect($middleware)->contains(fn ($m) => str_contains($m, 'EnsureRole') || str_contains($m, 'EnsureSteward'));
        $limited = collect($middleware)->contains(fn ($m) => str_contains($m, 'ThrottleRequests'));
        // Livewire checks the component's page; the signed file routes check
        // their signature; the old addresses only redirect.
        $own = str_contains($route->uri(), 'livewire-') || str_starts_with($route->uri(), 'storage/') || str_contains($route->getActionName(), 'RedirectController');
        if (! $signedIn && ! $limited && ! $own) {
            $open[] = implode('|', $route->methods()).' '.$route->uri();
        }
    }

    expect($open)->toBe([]);
});

it('locks a person after five wrong PINs, whatever address the guesses come from', function () {
    completeSetup();
    $adult = Person::factory()->create(['pin_hash' => bcrypt('1357')]);
    $token = rememberBrowser($adult);

    for ($i = 0; $i < 5; $i++) {
        $this->withCookie(\App\Support\Devices::COOKIE, $token)->withServerVariables(['REMOTE_ADDR' => "10.0.0.$i"])
            ->post("/who/{$adult->id}", ['pin' => '0000']);
    }
    $this->withCookie(\App\Support\Devices::COOKIE, $token)->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
        ->post("/who/{$adult->id}", ['pin' => '1357']);

    expect($adult->fresh()->locked_until)->not->toBeNull();
    $this->assertGuest();
});

it('requests nothing from another host in any page, script or game (content rule 6)', function () {
    $files = [
        ...File::glob(resource_path('views/**/*.blade.php')), ...File::glob(resource_path('views/*.blade.php')),
        ...File::glob(public_path('app/*.js')), ...File::glob(public_path('app/*.css')), public_path('sw.js'),
        ...File::glob(public_path('classic/*.html')), ...File::glob(public_path('classic/*.js')), ...File::glob(public_path('classic/*.css')),
    ];
    $found = [];
    foreach ($files as $file) {
        $text = File::get($file);
        // Anything a page fetches by itself: src, url(), @import, fetch, sockets,
        // stylesheets and preloads. (Plain links someone may choose to follow are not requests.)
        $patterns = [
            '/\bsrc\s*=\s*["\']?(https?:)?\/\/(?!localhost)/i',
            '/url\(\s*["\']?(https?:)?\/\/(?!www\.w3\.org)/i',
            '/@import\s+(url\()?["\']?(https?:)?\/\//i',
            '/\b(fetch|EventSource|WebSocket|sendBeacon|importScripts)\s*\(\s*["\'`](https?|wss?):\/\//i',
            '/<link\b[^>]*\brel=["\']?(stylesheet|preload|prefetch|preconnect|dns-prefetch|modulepreload|icon|manifest)[^>]*href=["\']?(https?:)?\/\//i',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $found[] = basename($file).': '.$m[0];
            }
        }
    }

    expect($found)->toBe([]);
});
