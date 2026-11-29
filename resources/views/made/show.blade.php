{{--
  A Bible or Message game made for the platform (Milestone 11): one page in
  the style of the classic games, using their stylesheet. Everything it plays
  with is inside the page (#game-data), so once open it needs no connection.
  The page script (public/app/made.js) draws each game from that data.
--}}
<!DOCTYPE html>
<html lang="{{ $page['lang'] }}" data-lite-default="{{ $liteDefault ? '1' : '0' }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<title>{{ $game->title }}</title>
<meta name="description" content="{{ $game->description }}"/>
<script>(function(){var r=document.documentElement,v=null;try{v=localStorage.getItem('ff.lite')}catch(e){}if(v==='1'||(v===null&&r.dataset.liteDefault==='1'))r.classList.add('lite')})()</script>
<link rel="stylesheet" href="/classic/family.css"/>
<link rel="stylesheet" href="{{ \App\Support\Asset::url('app/made.css') }}"/>
</head>
<body data-game="{{ $game->slug }}">

<main id="menu" class="view">
  <div class="wrap">
    <div class="menu-side">
      <a class="btn btn-quiet home" href="/play">{{ __('made_games.all_games') }}</a>
      <header class="masthead">
        <span class="crest-emoji" aria-hidden="true">{{ $game->picture }}</span>
        <h1>{{ $game->title }}</h1>
        <p class="lede">{{ $text['lede'] }}</p>
        <ul class="teaches" aria-label="{{ __('made_games.teaches') }}">
          @foreach ($text['teaches'] as $t)<li>{{ $t }}</li>@endforeach
        </ul>
      </header>
    </div>

    <form id="setup" novalidate>
      <fieldset>
        <legend>{{ __('made_games.players') }}</legend>
        <div class="nlist" id="plist"></div>
        <button class="btn btn-quiet add" type="button" id="add-player">{{ __('made_games.add_player') }}</button>
      </fieldset>

      @if ($game->slug === 'bible-journeys')
        <fieldset>
          <legend>{{ __('made_games.games.bible-journeys.journey') }}</legend>
          <div class="pick-list" id="journeys"></div>
          <p class="hint">{{ __('made_games.games.bible-journeys.turns_help') }}</p>
        </fieldset>
      @else
        <fieldset>
          <legend>{{ __('made_games.turns') }}</legend>
          <div class="seg" style="--n:3">
            @foreach ([3, 5, 10] as $n)
              <input type="radio" name="turns" id="turns-{{ $n }}" value="{{ $n }}" @checked($n === 5)/><label for="turns-{{ $n }}">{{ $n }}</label>
            @endforeach
          </div>
        </fieldset>
      @endif

      @if ($game->slug === 'verse-builder')
        <fieldset>
          <legend>{{ __('made_games.games.verse-builder.level') }}</legend>
          <div class="seg" style="--n:3">
            @foreach (['easy', 'medium', 'hard'] as $level)
              <input type="radio" name="level" id="level-{{ $level }}" value="{{ $level }}" @checked($level === 'medium')/><label for="level-{{ $level }}">{{ __("made_games.games.verse-builder.$level") }}</label>
            @endforeach
          </div>
          <p class="hint" id="level-hint" aria-live="polite">{{ __('made_games.games.verse-builder.level_help.medium') }}</p>
        </fieldset>
      @endif
    </form>

    <div class="menu-go">
      <p class="hint center" id="too-few" hidden>{{ __('made_games.too_few') }}</p>
      <button class="btn btn-primary" type="submit" form="setup" id="start-btn">{{ __('made_games.start') }}</button>
      <button class="btn btn-quiet howto-btn" type="button" id="howto-open">{{ __('made_games.howto') }}</button>
      <p class="hint center">{{ __('made_games.offline_note') }}</p>
    </div>
  </div>
</main>

<main id="game" class="view" hidden>
  <div class="topbar">
    <button class="btn btn-quiet" type="button" id="to-menu">{{ __('made_games.menu') }}</button>
    <h1>{{ $game->title }}</h1>
    <span class="turn-n" id="turn-n"></span>
  </div>
  <div class="scoreboard" id="board"></div>
  <div class="panel">
    <section class="step" id="play" aria-labelledby="prompt">
      <p class="kicker" id="whose"><span class="dot" aria-hidden="true"></span><span id="whose-name"></span></p>
      @if ($land !== null)
        <figure class="map" id="map-box">
          <svg id="map" role="img" aria-labelledby="map-title" viewBox="0 0 360 180" preserveAspectRatio="xMidYMid meet"><title id="map-title"></title><path class="land" d="{{ $land }}"/><g id="map-route"></g></svg>
        </figure>
      @endif
      <h2 id="prompt" tabindex="-1"></h2>
      <div id="stage"></div>
      <div id="reveal" class="reveal" hidden aria-live="polite">
        <p class="reveal-line" id="verdict"></p>
        <div id="source"></div>
        <button class="btn btn-quiet flag-btn" type="button" id="flag-open" hidden>{{ __('made_games.flag') }}</button>
      </div>
      <div class="controls">
        <button class="btn btn-primary big" type="button" id="next" hidden>{{ __('made_games.next') }}</button>
      </div>
    </section>
  </div>
</main>

<div class="scrim" id="final" hidden>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="final-title" aria-describedby="final-sub">
    <div class="scroll">
      <div class="final-head">
        <span class="crest-emoji" aria-hidden="true">{{ $game->picture }}</span>
        <h2 id="final-title"></h2>
        <p class="sub" id="final-sub"></p>
      </div>
      <ol class="frows" id="frows"></ol>
    </div>
    <div class="actions">
      <button class="btn btn-primary" type="button" id="again">{{ __('made_games.again') }}</button>
      <button class="btn btn-secondary" type="button" id="final-menu">{{ __('made_games.menu') }}</button>
    </div>
  </div>
</div>

<div class="scrim" id="howto" hidden>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="howto-title">
    <h2 id="howto-title">{{ __('made_games.howto_title') }}</h2>
    <p class="sub">{{ $text['howto'] }}</p>
    <div class="actions"><button class="btn btn-primary" type="button" data-close>{{ __('made_games.close') }}</button></div>
  </div>
</div>

@if ($page['canFlag'])
  <div class="scrim" id="flag" hidden>
    <form class="sheet" role="dialog" aria-modal="true" aria-labelledby="flag-title" aria-describedby="flag-help" id="flag-form">
      <h2 id="flag-title">{{ __('made_games.flag_title') }}</h2>
      <p class="sub" id="flag-help">{{ __('made_games.flag_help') }}</p>
      <label class="label" for="flag-reason">{{ __('made_games.flag_reason') }}</label>
      <textarea class="input" id="flag-reason" rows="3" minlength="3" maxlength="{{ config('familyfun.flag_reason_max') }}" required></textarea>
      <p class="hint" id="flag-status" aria-live="polite"></p>
      <div class="actions">
        <button class="btn btn-primary" type="submit">{{ __('made_games.flag_send') }}</button>
        <button class="btn btn-secondary" type="button" data-close>{{ __('made_games.flag_cancel') }}</button>
      </div>
    </form>
  </div>
@endif

<p class="sr-only" id="announce" aria-live="polite"></p>
<script type="application/json" id="game-data">@json($page)</script>
<script src="{{ \App\Support\Asset::url('app/made.js') }}" defer></script>
</body>
</html>
