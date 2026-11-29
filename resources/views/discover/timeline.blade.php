{{-- The timeline: articles placed in time; the Bible's own articles in the order of its books. --}}
@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('discover.eyebrow') }}</p>
    <h1>{{ $shelf === 'bible' ? __('discover.timeline.bible') : __('discover.timeline.title') }}</h1>
    <p class="muted">{{ __('discover.timeline.intro') }}</p>
  </header>

  @include('discover.views', ['view' => 'timeline'])

  <nav class="seasons chips-row" aria-label="{{ __('discover.timeline.filter') }}">
    <a class="chip" href="/discover/timeline" @if (! $shelf) aria-current="page" @endif>{{ __('discover.all_shelves') }}</a>
    @foreach (\App\Models\Game::SHELVES as $s)
      <a class="chip" href="/discover/timeline?shelf={{ $s }}" @if ($shelf === $s) aria-current="page" @endif>{{ __("play.shelves.$s.title") }}</a>
    @endforeach
  </nav>

  <section aria-labelledby="dated-title">
    <h2 id="dated-title" class="sr-only">{{ $shelf === 'bible' ? __('discover.timeline.bible') : __('discover.timeline.title') }}</h2>
    @if ($dated->isEmpty())
      <p class="muted">{{ __('discover.timeline.dated_empty') }}</p>
    @else
      <ol class="tl">
        @foreach ($dated as $article)
          <li class="tl-item sh-{{ $article->shelf }}">
            <span class="tl-year">{{ $article->when() }}</span>
            <a class="tl-card card" href="/discover/{{ $article->id }}">
              <span class="eyebrow">{{ __("play.shelves.{$article->shelf}.title") }}@if ($article->place) · {{ $article->place }}@endif</span>
              <span class="name">{{ $article->title }}</span>
              @if ($article->summary)<span class="desc muted">{{ $article->summary }}</span>@endif
            </a>
          </li>
        @endforeach
      </ol>
    @endif
  </section>

  @if ($undated->isNotEmpty())
    <section aria-labelledby="order-title">
      <div class="sec-h"><h2 id="order-title">{{ __('discover.timeline.bible_order') }}</h2></div>
      <p class="muted">{{ __('discover.timeline.bible_order_help') }}</p>
      <ol class="tl tl-order">
        @foreach ($undated as $article)
          <li class="tl-item sh-bible">
            <span class="tl-year">{{ $article->ref_scripture }}</span>
            <a class="tl-card card" href="/discover/{{ $article->id }}">
              <span class="name">{{ $article->title }}</span>
              @if ($article->summary)<span class="desc muted">{{ $article->summary }}</span>@endif
            </a>
          </li>
        @endforeach
      </ol>
    </section>
  @endif
@endsection
