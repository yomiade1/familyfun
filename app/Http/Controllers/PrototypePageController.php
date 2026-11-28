<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Temporary pages for Milestone 1: serves the prototype landing page at "/"
 * and the platform prototype at "/platform", straight from docs/prototype/.
 *
 * The prototype files point at the games with "../../public/classic/" so that
 * they open from their folder. Here those links are rewritten to "/classic/",
 * and the links between the two prototype pages to "/" and "/platform".
 * Milestone 2 replaces "/" with the real landing page.
 */
class PrototypePageController
{
    /** @var array<string, string> */
    private const PAGES = [
        'landing' => 'index.html',
        'platform' => 'platform.html',
    ];

    public function landing(): Response
    {
        return $this->page('landing');
    }

    public function platform(): Response
    {
        return $this->page('platform');
    }

    /** Rewrites a prototype page so its links work when served by the app. */
    public static function rewrite(string $html): string
    {
        $html = str_replace('../../public/classic/', '/classic/', $html);

        // Links between the two prototype pages: href="index.html",
        // href="platform.html#/play", location.href = 'platform.html#/join'.
        return preg_replace(
            ['/(["\'])index\.html(?=[#"\'])/', '/(["\'])platform\.html(?=[#"\'])/'],
            ['$1/', '$1/platform'],
            $html,
        );
    }

    private function page(string $key): Response
    {
        $html = file_get_contents(base_path('docs/prototype/'.self::PAGES[$key]));

        return response(self::rewrite($html), 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
        ]);
    }
}
