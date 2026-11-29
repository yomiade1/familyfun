{{-- A classic game inside the platform: a slim bar with the family name and a way back, the game page beneath it. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $settings->accent() }}" @include('partials.lite-attrs')>
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<title>{{ __('common.title', ['page' => $game->title, 'family' => $settings->familyName()]) }}</title>
@include('partials.head')
</head>
<body class="framed">
<a class="skip" href="#game">{{ __('play.frame.skip') }}</a>
<header class="frame-bar">
  <a class="btn plain sm" href="/play" aria-label="{{ __('play.frame.back_label') }}"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>{{ __('play.frame.back') }}</a>
  <span class="frame-title"><b>{{ $game->title }}</b><small data-family>{{ $settings->familyName() }}</small></span>
  <span class="av" aria-hidden="true">{{ auth()->user()->avatarEmoji() }}</span>
</header>
<main class="frame-main">
  <iframe id="game" src="{{ $game->pageUrl() }}" title="{{ __('play.frame.game_label', ['title' => $game->title]) }}"></iframe>
</main>
<script type="application/json" id="frame-data">@json($frame)</script>
<script src="{{ \App\Support\Asset::url('app/frame.js') }}" defer></script>
<script src="{{ \App\Support\Asset::url('app/outbox.js') }}" defer></script>
</body>
</html>
