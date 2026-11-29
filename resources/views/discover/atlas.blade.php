{{-- The atlas: articles on the globe, and a list of every place that does everything the globe does. --}}
@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('discover.eyebrow') }}</p>
    <h1>{{ __('discover.atlas.title') }}</h1>
    <p class="muted">{{ __('discover.atlas.intro') }}</p>
  </header>

  @include('discover.views', ['view' => 'atlas'])

  <div class="atlas">
    <canvas class="globe" id="atlas-globe" role="img" aria-label="{{ $places->isNotEmpty() ? __('discover.atlas.globe', ['places' => $places->pluck('name')->implode(', ')]) : __('discover.atlas.globe_empty') }}"></canvas>

    <section aria-labelledby="places-title" class="atlas-list">
      <h2 id="places-title">{{ __('discover.atlas.list') }}</h2>
      @forelse ($byShelf as $s => $list)
        <h3 class="sub-h">{{ __("play.shelves.$s.title") }}</h3>
        <ul class="places">
          @foreach ($list as $article)
            <li><a href="/discover/{{ $article->id }}"><b>{{ $article->place }}</b><span>{{ $article->title }}</span></a></li>
          @endforeach
        </ul>
      @empty
        <p class="muted">{{ __('discover.atlas.empty') }}</p>
      @endforelse
    </section>
  </div>

  <script type="application/json" id="discover-data">@json(['places' => $places])</script>
  <script src="{{ \App\Support\Asset::url('app/globe.js') }}" defer></script>
  <script src="{{ \App\Support\Asset::url('app/discover.js') }}" defer></script>
@endsection
