<?php

namespace App\Http\Middleware;

use App\Support\Asset;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Names the family pages' stylesheet in the response headers (Milestone 12),
 * so a browser on a slow connection starts fetching it while the page itself
 * is still arriving, instead of after reading the page's head.
 */
class PreloadStyles
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $css = Asset::url('app/app.css');
        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html')
            && is_string($content = $response->getContent()) && str_contains($content, $css)) {
            $response->headers->set('Link', "<{$css}>; rel=preload; as=style", false);
        }

        return $response;
    }
}
