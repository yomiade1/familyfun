{{-- The public landing page, rebuilt from docs/prototype/index.html. --}}
@php
    $bibleGames = ['ark' => true, 'charades' => true, 'who-am-i' => true, 'scramble' => true, 'bible' => false, 'pilgrim' => false];
    $learningGames = ['ages-3-7', 'ages-8-12', 'ages-12-up'];
    $signedIn = auth()->check();
    $gameTile = function (string $slug, bool $new = false) {
        return view('landing.tile', ['slug' => $slug, 'new' => $new])->render();
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $settings->accent() }}" data-lite-default="{{ $settings->dataSaverDefault() ? '1' : '0' }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<title>{{ __('common.title_short', ['family' => $settings->familyName()]) }}</title>
<meta name="description" content="{{ __('landing.description') }}"/>
@include('partials.head')
</head>
<body class="lp">
<a class="skip" href="#games">{{ __('landing.skip') }}</a>
<header class="wrap top">
  <a class="brand" href="/" aria-label="{{ __('common.logo_label') }}">
    @include('partials.logo')
    <span>{{ __('common.product') }}@if ($settings->hasFamilyName())<small data-family>{{ $settings->familyName() }}</small>@endif</span>
  </a>
  <a class="link" href="#games">{{ __('landing.nav.games') }}</a>
  <a class="link" href="#together">{{ __('landing.nav.together') }}</a>
  <a class="link" href="#own">{{ __('landing.nav.own') }}</a>
  <a class="btn" href="/home">{{ __('landing.nav.enter') }}</a>
</header>

<main class="wrap">
  <section class="hero" aria-labelledby="title">
    <div>
      <p class="eyebrow">{{ __('landing.hero.eyebrow') }}</p>
      <h1 id="title">{{ __('landing.hero.title') }} <em>{{ __('landing.hero.title_em') }}</em></h1>
      <p class="lede">{{ __('landing.hero.lede') }}</p>
      <div class="cta">
        <a class="btn gold big" href="/home">{{ __('landing.hero.enter') }} <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        <a class="btn ghost big" href="#games">{{ __('landing.hero.play_now') }}</a>
      </div>
      <form class="join" id="join" novalidate method="{{ $join === 'post' ? 'post' : 'get' }}" action="{{ $join === 'post' ? '/live/join' : '/join' }}" data-join="{{ $join }}">
        @if ($join === 'post') @csrf @endif
        <label for="code">{{ __('landing.hero.code_label') }}</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="off" maxlength="7" placeholder="{{ __('landing.hero.code_placeholder') }}" aria-describedby="join-note"/>
        <button class="btn">{{ __('landing.hero.join') }}</button>
        <p class="join-note" id="join-note" aria-live="polite">{{ session('join_error') }}</p>
      </form>
      <blockquote class="opening">
        {{ __('landing.hero.verse') }}
        <cite>{{ __('landing.hero.verse_ref') }}</cite>
      </blockquote>
    </div>
    <div class="sky">
      <canvas class="globe" id="globe" role="img" aria-label="{{ count($places) ? __('landing.hero.globe', ['places' => collect($places)->pluck('name')->join(', ')]) : __('landing.hero.globe_empty') }}"></canvas>
      @if (count($places))
        <ul class="clocks" id="clocks" aria-label="{{ __('landing.hero.clocks_label') }}"></ul>
        <p class="fine">{{ __('landing.hero.clocks_fine') }}</p>
      @endif
    </div>
  </section>

  <section id="together" aria-labelledby="together-title">
    <div class="sec-head">
      <h2 class="label" id="together-title">{{ __('landing.together.title') }} <span class="pill">{{ __('landing.together.pill') }}</span></h2>
      <p class="sub">{{ __('landing.together.sub') }}</p>
    </div>
    <ul class="next">
      @foreach (['live' => ['play', '#fde3dc', '🎉'], 'village' => ['village', '#dff2e3', '🏡'], 'studio' => ['studio', '#fdf0cc', '🪄']] as $key => [$hash, $colour, $pic])
        {{-- The prototype at /platform is for signed-in family only (Milestone 3). --}}
        @if ($signedIn)
        <li><a href="/platform#/{{ $hash }}"><span class="pic" style="--c:{{ $colour }}" aria-hidden="true">{{ $pic }}</span><h3>{{ __("landing.together.$key.title") }}</h3>
          <p>{{ __("landing.together.$key.body") }}</p><span class="more">{{ __("landing.together.$key.more") }}</span></a></li>
        @else
        <li><div><span class="pic" style="--c:{{ $colour }}" aria-hidden="true">{{ $pic }}</span><h3>{{ __("landing.together.$key.title") }}</h3>
          <p>{{ __("landing.together.$key.body") }}</p></div></li>
        @endif
      @endforeach
    </ul>
  </section>

  <section aria-labelledby="shelves-title">
    <div class="sec-head">
      <h2 class="label" id="shelves-title">{{ __('landing.shelves.title') }}</h2>
      <p class="sub">{{ __('landing.shelves.sub') }}</p>
    </div>
    <ul class="next shelves">
      @foreach (['bible' => ['#e6e1fa', '📖'], 'message' => ['#fdf0cc', '🕊️'], 'learning' => ['#dff2e3', '🌍']] as $key => [$colour, $pic])
        <li><div><span class="pic" style="--c:{{ $colour }}" aria-hidden="true">{{ $pic }}</span><h3>{{ __("landing.shelves.$key.title") }}</h3><p>{{ __("landing.shelves.$key.body") }}</p></div></li>
      @endforeach
    </ul>
  </section>

  <div id="games" style="display:contents">
    <svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
      <defs>
        <path id="star" d="M0-2.9L.7-.97 2.76-.9 1.14.37 1.7 2.35 0 1.2-1.7 2.35-1.14.37-2.76-.9-.7-.97Z" fill="#fff"/>
        <path id="star-plain" d="M0-2.9L.7-.97 2.76-.9 1.14.37 1.7 2.35 0 1.2-1.7 2.35-1.14.37-2.76-.9-.7-.97Z"/>
        <path id="chev" d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
      </defs>
    </svg>

    <section aria-labelledby="bible-games">
      <div class="sec-head">
        <h2 class="label" id="bible-games">{{ __('landing.games.bible') }}</h2>
        <p class="kbd-hint">{{ __('landing.games.kbd_press') }} <kbd>1</kbd> {{ __('landing.games.kbd_to') }} <kbd class="kbd-last">9</kbd><span class="kbd-zero"> {{ __('landing.games.kbd_or') }} <kbd>0</kbd></span> {{ __('landing.games.kbd_open') }}</p>
      </div>
      <ul class="games">
        @foreach ($bibleGames as $slug => $new)
          {!! $gameTile($slug, $new) !!}
        @endforeach
      </ul>
    </section>

    <div class="duo">
    <section aria-labelledby="learning">
      <div class="sec-head">
        <h2 class="label" id="learning">{{ __('landing.games.learning') }}</h2>
      </div>
      <ul class="games three">
        @foreach ($learningGames as $slug)
          {!! $gameTile($slug) !!}
        @endforeach
      </ul>
    </section>

    <section aria-labelledby="classics">
      <div class="sec-head">
        <h2 class="label" id="classics">{{ __('landing.games.classics') }}</h2>
      </div>
      <ul class="games">
        {!! $gameTile('connect4') !!}
      </ul>
    </section>
    </div>
  </div>

  <section id="own" class="own" aria-labelledby="own-title">
    <div>
      <p class="eyebrow">{{ __('landing.own.eyebrow') }}</p>
      <h2 id="own-title">{{ __('landing.own.title') }}</h2>
      <p>{{ __('landing.own.body') }}</p>
    </div>
    <ul>
      @foreach (['alone', 'shape', 'keep'] as $key)
        <li><b>{{ __("landing.own.$key.title") }}</b>{{ __("landing.own.$key.body") }}</li>
      @endforeach
    </ul>
    @if ($signedIn)
      <a class="btn gold" href="/platform#/blueprint">{{ __('landing.own.more') }}</a>
    @endif
  </section>
</main>
<footer class="wrap foot">
  <div class="weave" aria-hidden="true"></div>
  <p><span>{{ __('landing.foot.note') }}</span>@if ($signedIn)<a href="/platform#/blueprint">{{ __('landing.foot.blueprint') }}</a>@endif<a href="{{ $signedIn ? '/credits' : '#credits' }}">{{ __('credits.link') }}</a></p>
  @unless ($signedIn)
    <section class="credits-mini" id="credits" aria-labelledby="credits-title">
      <h2 id="credits-title">{{ __('credits.title') }}</h2>
      @include('partials.credits-list')
    </section>
  @endunless
</footer>
<script type="application/json" id="ff-data">@json(['places' => $places, 'strings' => ['joinSignIn' => __('landing.hero.join_sign_in'), 'joinShort' => __('landing.hero.join_short')]])</script>
<script src="{{ \App\Support\Asset::url('app/globe.js') }}" defer></script>
<script src="{{ \App\Support\Asset::url('app/landing.js') }}" defer></script>
</body>
</html>
