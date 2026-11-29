{{-- An article: large readable type, read aloud, its picture, its references and its quiz. --}}
@extends('layouts.app')

@section('content')
  @php $me = auth()->user(); $s = $article->shelf; @endphp
  <article class="article" aria-labelledby="art-title">
    <header class="page-h">
      <p class="eyebrow"><a href="/discover">{{ __('discover.back') }}</a> · <a href="/discover?shelf={{ $s }}">{{ __("play.shelves.$s.title") }}</a> · {{ __("discover.topics.$s.{$article->topic}") }}</p>
      <h1 id="art-title">{{ $article->title }}</h1>
      @if ($article->summary)<p class="art-sum">{{ $article->summary }}</p>@endif
      <p class="muted">
        @if ($article->when())<span>{{ __('discover.when') }}: {{ $article->when() }}</span> · @endif
        @if ($article->place)<span>{{ __('discover.where') }}: {{ $article->place }}</span> · @endif
        {{ $article->starter ? __('discover.by_starter') : __('discover.by', ['name' => $article->author?->name ?? '—']) }}
      </p>
      @if ($me->isSteward())
        <p>
          @if ($article->isFlagged())<span class="tag flagged">{{ __('packs.flagged') }}</span>
          @elseif ($article->status === 'pending')<span class="tag">{{ __('packs.waiting') }}</span>
          @elseif ($article->review_state === 'unreviewed')<span class="tag">{{ __('packs.not_reviewed') }}</span>@endif
        </p>
      @endif
    </header>

    <div class="bar-acts">
      <button class="btn sm plain" type="button" id="read-aloud" aria-pressed="false" hidden>{{ __('discover.read_aloud') }}</button>
      @if ($article->isEditableBy($me))
        <a class="btn sm plain" href="/studio/articles/{{ $article->id }}">{{ __('discover.edit') }}</a>
      @endif
    </div>

    @if ($article->image)
      <figure class="art-pic" data-pic data-src="/discover/{{ $article->id }}/picture?v={{ substr(md5($article->image), 0, 8) }}">
        <img alt="{{ $article->image_alt ?? '' }}" width="{{ $article->image_width }}" height="{{ $article->image_height }}" loading="lazy" decoding="async" hidden/>
        <div class="art-pic-ask" hidden>
          <p class="muted">{{ __('discover.picture_saver') }}</p>
          <button class="btn sm plain" type="button" data-act="pic">{{ __('discover.picture_show') }}</button>
        </div>
        <noscript><img src="/discover/{{ $article->id }}/picture?v={{ substr(md5($article->image), 0, 8) }}" alt="{{ $article->image_alt ?? '' }}" width="{{ $article->image_width }}" height="{{ $article->image_height }}" loading="lazy"/></noscript>
      </figure>
    @endif

    <div class="art-text" id="art-text">
      @if ($article->body){{ \App\Support\ArticleText::html($article->body) }}@endif

      @if ($s === 'message' && $article->sermon)
        @php $sermon = $article->sermon; @endphp
        <section class="card art-facts" aria-labelledby="facts-title">
          <h2 id="facts-title" class="sub-h">{{ __('discover.facts') }}</h2>
          <dl>
            <dt>{{ __('discover.facts_items.title') }}</dt><dd><cite>{{ $sermon->title }}</cite></dd>
            <dt>{{ __('discover.facts_items.code') }}</dt><dd>{{ $sermon->code }}</dd>
            @if ($sermon->date_text)<dt>{{ __('discover.facts_items.date') }}</dt><dd>{{ $sermon->date_text }}</dd>@endif
            @if ($sermon->location)<dt>{{ __('discover.facts_items.place') }}</dt><dd>{{ $sermon->location }}</dd>@endif
            @if ($sermon->building)<dt>{{ __('discover.facts_items.building') }}</dt><dd>{{ $sermon->building }}</dd>@endif
          </dl>
        </section>
      @endif

      @if ($s === 'message' && $article->passages)
        <section class="art-quotes" aria-labelledby="quotes-title">
          <h2 id="quotes-title">{{ __('discover.quotes') }}</h2>
          @foreach ($article->passages as $p)
            @php $ps = $sermons[$p['sermon']] ?? null; @endphp
            <figure class="art-quote">
              @if (! empty($p['quote']))<blockquote class="sermon-quote">{{ $p['quote'] }}</blockquote>@endif
              <figcaption class="ref-line"><span aria-hidden="true">🕊️</span> <cite>{{ $ps?->title ?? $p['sermon'] }}</cite> · {{ $p['sermon'] }} · {{ __('discover.paragraph', ['n' => $p['paragraph']]) }}</figcaption>
            </figure>
          @endforeach
        </section>
      @endif

      @if ($s === 'bible' && $article->ref_scripture)
        <p class="ref-line art-ref"><span aria-hidden="true">📖</span> {{ __('discover.scripture') }}: {{ $article->ref_scripture }}</p>
      @endif
    </div>
  </article>

  <section class="card host-card art-quiz" aria-labelledby="quiz-title">
    <h2 id="quiz-title" class="sub-h">{{ __('discover.quiz') }}</h2>
    @if ($pack)
      <p class="muted">{{ __('discover.quiz_help', ['title' => $pack->title, 'questions' => trans_choice('studio.questions_count', $pack->questions_count, ['count' => $pack->questions_count])]) }}</p>
      <div class="bar-acts">
        <a class="btn gold big" href="/practice/{{ $pack->id }}?again=1" id="play-quiz">{{ __('discover.quiz_go') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></a>
        <a class="btn plain" href="/packs/{{ $pack->id }}">{{ __('discover.quiz_host') }}</a>
      </div>
    @else
      <p class="muted">{{ __('discover.no_quiz') }}</p>
    @endif
  </section>

  @if ($me->isGrownUp())
    <section class="card form pack-tools">
      @include('packs.flag', ['type' => 'article', 'id' => $article->id])
    </section>
  @endif

  <script type="application/json" id="discover-data">@json($readAloud)</script>
  <script src="{{ \App\Support\Asset::url('app/discover.js') }}" defer></script>
@endsection
