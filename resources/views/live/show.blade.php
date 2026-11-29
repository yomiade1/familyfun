{{-- The live game: one full-screen night stage, drawn by public/app/live.js from the server's state. --}}
@php
    $me = auth()->user();
    $finished = $game->isFinished();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $settings->accent() }}" data-lite-default="{{ $settings->dataSaverDefault() ? '1' : '0' }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<meta name="robots" content="noindex"/>
<title>{{ __('common.title', ['page' => __('live.title_code', ['code' => $game->code]), 'family' => $settings->familyName()]) }}</title>
@include('partials.head')
</head>
<body class="live-body">
<a class="skip" href="#stage-view">{{ __('common.skip') }}</a>
<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <defs>
    <symbol id="i-go" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></symbol>
    <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12.5 4.5 4.5L19 7.5"/></symbol>
    <symbol id="i-x" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></symbol>
    <symbol id="i-sound" viewBox="0 0 24 24"><path d="M4 9.5v5h3.5L12 18V6L7.5 9.5zM15.5 9a4 4 0 0 1 0 6M18 6.5a7.5 7.5 0 0 1 0 11"/></symbol>
    <symbol id="i-mute" viewBox="0 0 24 24"><path d="M4 9.5v5h3.5L12 18V6L7.5 9.5zM16 9.5l5 5M21 9.5l-5 5"/></symbol>
    <symbol id="s0" viewBox="0 0 24 24"><path d="M12 3 22 20H2z"/></symbol>
    <symbol id="s1" viewBox="0 0 24 24"><path d="M12 2 22 12 12 22 2 12z"/></symbol>
    <symbol id="s2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></symbol>
    <symbol id="s3" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/></symbol>
  </defs>
</svg>

<main class="full nightbox live" id="stage" aria-label="{{ __('live.stage_label') }}">
  <div class="live-tools">
    <a class="iconbtn" href="/play" id="leave" aria-label="{{ __('live.leave') }}"><svg class="ic" aria-hidden="true"><use href="#i-x"/></svg></a>
    <p class="net" id="net" role="status" hidden></p>
    <button class="iconbtn" id="snd" type="button" aria-pressed="true" hidden><svg class="ic" aria-hidden="true"><use href="#i-sound"/></svg></button>
  </div>
  <div class="inner" id="stage-view" tabindex="-1">
    @if (! $player)
      @if ($finished)
        <h1>{{ __('live.join.finished') }}</h1>
        <p class="muted">{{ __('live.join.finished_body') }}</p>
        <a class="btn gold big" href="/play">{{ __('live.join.to_play') }}</a>
      @else
        <p class="eyebrow">{{ __('live.title_code', ['code' => substr($game->code, 0, 3).' '.substr($game->code, 3)]) }}</p>
        <h1>{{ __('live.join.invite', ['host' => $game->host?->name]) }}</h1>
        <p class="muted">{{ __('live.join.invite_body', ['cover' => $game->pack?->cover, 'title' => $game->pack?->title]) }}</p>
        <form method="post" action="/live/join">
          @csrf
          <input type="hidden" name="code" value="{{ $game->code }}"/>
          <button class="btn gold big" id="join-now">{{ __('live.join.confirm') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
        </form>
      @endif
    @else
      <noscript><p class="note">{{ __('live.no_script') }}</p></noscript>
    @endif
  </div>
</main>
<canvas id="confetti" aria-hidden="true" hidden></canvas>
<div id="toasts" role="status" aria-live="polite"></div>
<div id="say" class="sr-only" aria-live="assertive"></div>
@if ($player)
<form id="again-form" method="post" action="/live" hidden>@csrf<input type="hidden" name="pack" value="{{ $game->pack_id }}"/><input type="hidden" name="again" value="{{ $game->id }}"/></form>
<form id="next-form" method="post" action="/live/join" hidden>@csrf<input type="hidden" name="code" value=""/></form>
<script type="application/json" id="ff-live">@json($boot)</script>
<script src="{{ \App\Support\Asset::url('app/live.js') }}" defer></script>
@endif
</body>
</html>
