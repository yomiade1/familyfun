{{-- The Play screen: the game library, grouped by shelf, with an age filter and a search box. --}}
@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('play.eyebrow') }}</p>
    <h1>{{ __('play.title') }}</h1>
    <p class="muted">{{ __('play.intro') }}</p>
  </header>

  <form class="card finder" method="get" action="/play" role="search" aria-label="{{ __('play.filter_label') }}" id="finder">
    <div class="field">
      <label for="q">{{ __('play.search') }}</label>
      <input class="inp" id="q" name="q" type="search" value="{{ $query }}" maxlength="80" autocomplete="off" placeholder="{{ __('play.search_placeholder') }}"/>
    </div>
    <fieldset class="ages">
      <legend>{{ __('play.age') }}</legend>
      <label><input type="radio" name="age" value="" @checked($age === null)/>{{ __('play.ages.any') }}</label>
      @foreach ($ages as $step)
        <label><input type="radio" name="age" value="{{ $step }}" @checked($age === $step)/>{{ __("play.ages.$step") }}</label>
      @endforeach
    </fieldset>
    <div class="bar-acts">
      <button class="btn sm" type="submit" id="apply">{{ __('play.apply') }}</button>
      <p class="muted found" id="found" role="status" aria-live="polite">{{ trans_choice('play.found', $count, ['count' => $count]) }}</p>
    </div>
    @if ($ageLimit !== null)
      <p class="muted">{{ __('play.age_limit', ['age' => $ageLimit]) }}</p>
    @endif
  </form>

  @foreach ($shelves as $shelf => $games)
    <section class="shelf" aria-labelledby="shelf-{{ $shelf }}" data-shelf="{{ $shelf }}">
      <div class="sec-h">
        <h2 id="shelf-{{ $shelf }}"><span aria-hidden="true">{{ __("play.shelves.$shelf.picture") }}</span> {{ __("play.shelves.$shelf.title") }}</h2>
        <p>{{ __("play.shelves.$shelf.sub") }}</p>
      </div>
      @php $shelfPacks = $packs[$shelf]; @endphp
      @if ($shelfPacks->isNotEmpty())
        <h3 class="sub-h">{{ __('packs.shelf_quizzes') }}</h3>
        <ul class="grid packs">
          @foreach ($shelfPacks as $pack)
            @include('packs.card', ['pack' => $pack, 'shown' => $packShown($pack)])
          @endforeach
        </ul>
      @endif
      @if ($games->isEmpty() && $shelfPacks->isEmpty() && $shelf === 'message')
        <div class="card soon empty">
          <span class="pic" aria-hidden="true">🕊️</span>
          <h3>{{ __('play.message_empty.title') }}</h3>
          <p class="muted">{{ __('play.message_empty.body') }}</p>
        </div>
      @elseif ($games->isNotEmpty())
        <ul class="lib">
          @foreach ($games as $game)
            <li data-min-age="{{ $game->min_age }}" data-text="{{ \App\Http\Controllers\PlayController::fold($game->title.' '.$game->description) }}" @if (! $shown($game)) hidden @endif>
              <a href="/play/{{ $game->slug }}">
                <span class="pic" aria-hidden="true">{{ $game->picture ?: '🎲' }}</span>
                <span class="body">
                  <span class="name">{{ $game->title }}</span>
                  <span class="desc">{{ $game->description }}</span>
                  <span class="meta">@if ($game->players){{ $game->players }} · @endif{{ $game->min_age === null ? __('play.any_age') : __('play.age_up', ['age' => $game->min_age]) }}</span>
                  @unless ($game->published)
                    <span class="tag">{{ __('play.hidden') }}</span>
                  @endunless
                </span>
              </a>
            </li>
          @endforeach
        </ul>
        <p class="muted none" @if (\App\Http\Controllers\PlayController::anyShown($games, $shown)) hidden @endif>{{ __('play.shelf_none') }}</p>
      @elseif ($shelfPacks->isEmpty())
        <p class="muted">{{ __('play.shelf_empty') }}</p>
      @endif
    </section>
  @endforeach

  <script type="application/json" id="play-data">@json(['found' => $foundTexts])</script>
  <script src="{{ \App\Support\Asset::url('app/play.js') }}" defer></script>
@endsection
