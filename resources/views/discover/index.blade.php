{{-- Discover: the family encyclopedia. Browse by shelf and topic, or search. --}}
@extends('layouts.app')

@section('content')
  @php $me = auth()->user(); @endphp
  <header class="page-h">
    <p class="eyebrow">{{ __('discover.eyebrow') }}</p>
    <h1>{{ __('discover.title') }}</h1>
    <p class="muted">{{ __('discover.intro') }}</p>
  </header>

  @include('discover.views', ['view' => 'browse'])

  <form class="card finder" method="get" action="/discover" role="search" aria-label="{{ __('discover.search_label') }}">
    <div class="form two-cols">
      <div class="field">
        <label for="q">{{ __('discover.search') }}</label>
        <input class="inp" id="q" name="q" type="search" value="{{ $q }}" maxlength="80" autocomplete="off" placeholder="{{ __('discover.search_placeholder') }}"/>
      </div>
      <div class="field">
        <label for="shelf">{{ __('discover.shelf_label') }}</label>
        <select class="inp" id="shelf" name="shelf">
          <option value="">{{ __('discover.all_shelves') }}</option>
          @foreach (\App\Models\Game::SHELVES as $s)
            <option value="{{ $s }}" @selected($shelf === $s)>{{ __("play.shelves.$s.title") }}</option>
          @endforeach
        </select>
      </div>
    </div>
    @if ($topic)<input type="hidden" name="topic" value="{{ $topic }}"/>@endif
    <div class="bar-acts">
      <button class="btn sm" type="submit">{{ __('discover.search_go') }}</button>
      @if ($filtered)
        <p class="muted found" role="status">{{ trans_choice('discover.found', $articles->count(), ['count' => $articles->count()]) }}</p>
        <a class="btn sm plain" href="/discover">{{ __('discover.clear') }}</a>
      @endif
    </div>
  </form>

  @if ($shelf)
    <nav class="seasons chips-row" aria-label="{{ __('discover.topic_label') }}">
      @php $base = array_filter(['q' => $q, 'shelf' => $shelf]); @endphp
      <a class="chip" href="/discover?{{ http_build_query($base) }}" @if (! $topic) aria-current="page" @endif>{{ __('discover.all_topics') }}</a>
      @foreach ($topics as $t)
        <a class="chip" href="/discover?{{ http_build_query($base + ['topic' => $t]) }}" @if ($topic === $t) aria-current="page" @endif>{{ __("discover.topics.$shelf.$t") }}</a>
      @endforeach
    </nav>
  @endif

  @if ($filtered)
    <section aria-labelledby="results-title">
      <h2 class="sr-only" id="results-title">{{ trans_choice('discover.found', $articles->count(), ['count' => $articles->count()]) }}</h2>
      @if ($articles->isEmpty())
        <p class="muted">{{ trans_choice('discover.found', 0) }}</p>
      @else
        <ul class="grid packs arts">@foreach ($articles as $article)@include('discover.card')@endforeach</ul>
      @endif
    </section>
  @elseif ($articles->isEmpty())
    <p class="muted">{{ __('discover.none') }}</p>
  @else
    @foreach ($byShelf as $s => $list)
      <section class="shelf" aria-labelledby="shelf-{{ $s }}">
        <div class="sec-h">
          <h2 id="shelf-{{ $s }}"><span aria-hidden="true">{{ __("play.shelves.$s.picture") }}</span> {{ __("play.shelves.$s.title") }}</h2>
          <a class="muted see" href="/discover?shelf={{ $s }}">{{ __('discover.see_shelf', ['shelf' => __("play.shelves.$s.title")]) }}</a>
        </div>
        @if ($list->isEmpty())
          <p class="muted">{{ __('discover.shelf_empty') }}</p>
        @else
          <ul class="grid packs arts">@foreach ($list as $article)@include('discover.card')@endforeach</ul>
        @endif
      </section>
    @endforeach
  @endif

  @if ($me->isGrownUp())
    <form method="post" action="/studio/articles" class="bar-acts">
      @csrf
      <button class="btn plain" type="submit" id="write-article"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('discover.write') }}</button>
    </form>
  @endif
@endsection
