<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The content security policy and framing rules for every page Laravel
 * draws (Milestone 13). docker/nginx.conf sends the other security headers,
 * and these same rules for the static files it serves itself.
 *
 * The policy names only this site: no page can load a script, style, font,
 * picture or frame from another host, or send anything to one (content rule
 * 6). Inline scripts run only when they are the very scripts this response
 * carries (their hashes are listed); the steward screens' Livewire and Alpine
 * also need 'unsafe-eval'. Only the Bible and Message games (/games/) may be
 * framed, and only by this site, for the Play screen's frame.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $frameable = $request->is('games/*');
        $response->headers->set('X-Frame-Options', $frameable ? 'SAMEORIGIN' : 'DENY');
        $response->headers->set('Content-Security-Policy', $this->policy($request, $response, $frameable));

        return $response;
    }

    public function policy(Request $request, Response $response, bool $frameable): string
    {
        $scripts = ["'self'"];
        $content = $response->getContent();
        if (is_string($content) && str_contains((string) $response->headers->get('Content-Type'), 'html')) {
            foreach (self::inlineScripts($content) as $script) {
                $scripts[] = "'sha256-".base64_encode(hash('sha256', $script, true))."'";
            }
        }
        if ($request->is('steward', 'steward/*', 'livewire*')) {
            $scripts[] = "'unsafe-eval'";
        }

        // The live socket: this site's own address (as ws:/wss:, which older
        // browsers do not count as 'self'), or the one configured for it.
        $host = $request->getHttpHost();
        $connect = ["'self'", "ws://$host", "wss://$host"];
        if ($socket = config('live.socket_url')) {
            $parts = parse_url((string) $socket);
            if (isset($parts['scheme'], $parts['host'])) {
                $connect[] = $parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');
            }
        }

        return implode('; ', [
            "default-src 'self'",
            'script-src '.implode(' ', array_unique($scripts)),
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "media-src 'self' data: blob:",
            'connect-src '.implode(' ', array_unique($connect)),
            "frame-src 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            'frame-ancestors '.($frameable ? "'self'" : "'none'"),
        ]);
    }

    /**
     * The bodies of the inline scripts a page will run (not JSON data blocks).
     *
     * @return list<string>
     */
    public static function inlineScripts(string $html): array
    {
        preg_match_all('#<script\b([^>]*)>(.*?)</script>#is', $html, $m, PREG_SET_ORDER);
        $out = [];
        foreach ($m as [, $attrs, $body]) {
            if (preg_match('/\bsrc\s*=/i', $attrs) || $body === '') {
                continue;
            }
            if (preg_match('/\btype\s*=\s*["\']?([^"\'\s>]+)/i', $attrs, $type)
                && ! in_array(strtolower($type[1]), ['text/javascript', 'module', 'application/javascript'], true)) {
                continue;
            }
            $out[] = $body;
        }

        return array_values(array_unique($out));
    }
}
