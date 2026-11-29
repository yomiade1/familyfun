<?php

namespace App\Http\Controllers;

use App\Support\Asset;
use App\Support\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * The installable web app (Milestone 12): its manifest, and the friendly page
 * the service worker (public/sw.js) shows when a page needs the network and
 * there is none. The offline page carries nobody's name or details: it is
 * kept on the device for everyone who uses it.
 */
class OfflineController extends Controller
{
    public function manifest(Settings $settings): JsonResponse
    {
        $family = $settings->familyName();

        return response()->json([
            'name' => __('common.title_short', ['family' => $family]),
            'short_name' => mb_strlen($family) <= 12 ? $family : __('common.product'),
            'description' => __('offline.manifest_description', ['family' => $family]),
            'lang' => str_replace('_', '-', app()->getLocale()),
            'start_url' => '/home',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#171034',
            'theme_color' => '#171034',
            'icons' => [
                ['src' => Asset::url('app/icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => Asset::url('app/icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => Asset::url('app/icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
                ['src' => Asset::url('app/icons/icon.svg'), 'sizes' => 'any', 'type' => 'image/svg+xml'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function page(): View
    {
        return view('offline', ['screen' => 'offline', 'title' => __('offline.title'), 'offline' => true]);
    }
}
