{{-- The family space: top bar, side rail on wide screens, bottom bar on phones. --}}
@php
    // The offline page (Milestone 12) is kept on the device for anyone, so it names nobody.
    $offline = $offline ?? false;
    $me = $offline ? null : auth()->user();
    $banner = $offline ? null : ($nightBanner ?? null);
    $shellData = ['toast' => $offline ? null : session('toast'), 'strings' => ['liteOn' => __('shell.data_saver_on'), 'liteOff' => __('shell.data_saver_off'),
        'offline' => __('offline.note'), 'online' => __('offline.back_online'), 'saved' => __('offline.saved_copy'), 'savedRefresh' => __('offline.saved_refresh')]];
    if ($banner) {
        // The banner's words, for its countdown and the change at the start.
        $shellData['banner'] = ['title' => $banner['night']->title, 'soon' => __('nights.banner.soon'), 'soonShort' => __('nights.banner.soon_short'),
            'now' => __('nights.banner.now'), 'minutes' => __('nights.banner.minutes')];
    }
    $icons = ['home' => 'i-home', 'play' => 'i-play', 'discover' => 'i-book', 'village' => 'i-world', 'studio' => 'i-wand', 'league' => 'i-cup'];
    // A steward can hide the league (Milestone 8).
    if (! $settings->leagueShown()) {
        unset($icons['league']);
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $settings->accent() }}" @include('partials.lite-attrs')>
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<title>{{ __('common.title', ['page' => $title ?? __("shell.nav.$screen"), 'family' => $settings->familyName()]) }}</title>
@include('partials.head')
<link rel="manifest" href="/manifest.webmanifest" crossorigin="use-credentials"/>
<link rel="icon" href="{{ \App\Support\Asset::url('app/icons/icon.svg') }}" type="image/svg+xml"/>
<link rel="apple-touch-icon" href="{{ \App\Support\Asset::url('app/icons/icon-192.png') }}"/>
</head>
<body>
<a class="skip" href="#view">{{ __('common.skip') }}</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="i-home" viewBox="0 0 24 24"><path d="M3 11.5 12 4l9 7.5M5.5 10v9.5h13V10M10 19.5v-5h4v5"/></symbol>
    <symbol id="i-play" viewBox="0 0 24 24"><rect x="2.5" y="7" width="19" height="11" rx="5.5"/><path d="M7 11v3M5.5 12.5h3M15.5 11.6h.01M18 13.6h.01"/></symbol>
    <symbol id="i-book" viewBox="0 0 24 24"><path d="M12 6.5C10 5 7 4.5 3.5 5v13c3.5-.5 6.5 0 8.5 1.5 2-1.5 5-2 8.5-1.5V5C17 4.5 14 5 12 6.5zM12 6.5v13"/></symbol>
    <symbol id="i-world" viewBox="0 0 24 24"><path d="M3 20h18M5 20v-8l4-3.5 4 3.5v8M13 20v-5h6v5M9 20v-3.5M16 12V7l-2 1"/></symbol>
    <symbol id="i-wand" viewBox="0 0 24 24"><path d="m4 20 11-11M13.5 7.5l3 3M18 3v3M16.5 4.5h3M7 4v2M6 5h2M19 12v2M18 13h2"/></symbol>
    <symbol id="i-cup" viewBox="0 0 24 24"><path d="M7 4h10v5a5 5 0 0 1-10 0zM7 6H4v1.5A3.5 3.5 0 0 0 7.5 11M17 6h3v1.5a3.5 3.5 0 0 1-3.5 3.5M12 14v4M8 20h8"/></symbol>
    <symbol id="i-leaf" viewBox="0 0 24 24"><path d="M5 19c0-9 5-14 15-14 0 10-5 15-14 14M5 19c3-5 6-8 10-10"/></symbol>
    <symbol id="i-lock" viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></symbol>
    <symbol id="i-go" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></symbol>
    <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="i-bin" viewBox="0 0 24 24"><path d="M5 7h14M10 7V4.5h4V7M7 7l1 12.5h8L17 7M10.5 11v5M13.5 11v5"/></symbol>
    <symbol id="i-flag" viewBox="0 0 24 24"><path d="M6 21V4M6 4h11l-2 4 2 4H6"/></symbol>
    <symbol id="i-down" viewBox="0 0 24 24"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></symbol>
    <symbol id="s0" viewBox="0 0 24 24"><path d="M12 3 22 20H2z"/></symbol>
    <symbol id="s1" viewBox="0 0 24 24"><path d="M12 2 22 12 12 22 2 12z"/></symbol>
    <symbol id="s2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></symbol>
    <symbol id="s3" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/></symbol>
    <symbol id="logo" viewBox="0 0 40 40"><rect width="40" height="40" rx="12" fill="#171034"/><circle cx="20" cy="20" r="11" fill="#3a67c9"/><path d="M14 13c3-1 6 0 6 3s-3 3-2 6 4 3 3 6c-4 1-8-1-9-5s0-8 2-10z" fill="#f4c95d"/><path d="M9.5 24a11 11 0 0 1 21 0" fill="none" stroke="#fff" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="1 4"/><circle cx="29" cy="11" r="4" fill="#ff6b4a" stroke="#171034" stroke-width="2"/></symbol>
  </defs>
</svg>

<div id="app">
  <nav class="nav" aria-label="{{ __('shell.nav_label') }}">
    <a class="brand rail-brand" href="/" aria-label="{{ __('common.logo_label') }}"><svg aria-hidden="true"><use href="#logo"/></svg><span><span data-family>{{ $settings->familyName() }}</span><small>{{ __('common.product') }}</small></span></a>
    @foreach ($icons as $key => $icon)
      <a href="/{{ $key }}" @if ($screen === $key) aria-current="page" @endif><svg class="ic" aria-hidden="true"><use href="#{{ $icon }}"/></svg>{{ __("shell.nav.$key") }}</a>
    @endforeach
    <p class="rail-foot">{{ __('shell.rail_foot') }}</p>
  </nav>
  <header class="top">
    <a class="brand" href="/" aria-label="{{ __('common.logo_label') }}"><svg aria-hidden="true"><use href="#logo"/></svg><span data-family>{{ $settings->familyName() }}</span></a>
    <span class="sp"></span>
    @if ($me?->isSteward())
      <a class="chip" href="/steward" aria-label="{{ __('shell.steward_label') }}"><svg class="ic" aria-hidden="true"><use href="#i-lock"/></svg><span class="tx">{{ __('shell.steward') }}</span></a>
    @endif
    <button class="chip" id="lite" type="button" aria-pressed="false"><svg class="ic" aria-hidden="true"><use href="#i-leaf"/></svg><span class="tx">{{ __('shell.data_saver') }}</span></button>
    @if ($me)
      <a class="me" href="/who" aria-label="{{ __('shell.change_player', ['name' => $me->name]) }}"><span class="av" aria-hidden="true">{{ $me->avatarEmoji() }}</span><span class="tx" aria-hidden="true">{{ $me->name }}</span></a>
    @endif
  </header>
  <main id="view" tabindex="-1">
    <p class="net-note" id="net-note" role="status" hidden></p>
    @if ($banner)@include('partials.night-banner')@endif
    @yield('content')
    @include('partials.foot')
  </main>
</div>

<div id="toasts" role="status" aria-live="polite"></div>
<div id="say" class="sr-only" aria-live="assertive"></div>
<script type="application/json" id="ff-data">@json($shellData)</script>
<script src="{{ \App\Support\Asset::url('app/shell.js') }}" defer></script>
<script src="{{ \App\Support\Asset::url('app/outbox.js') }}" defer></script>
</body>
</html>
