{{-- An article's card. --}}
<li class="card pack art-card">
  <a href="/discover/{{ $article->id }}">
    <span class="cover" style="--c:{{ ['bible' => '#2a1c66', 'message' => '#7a4bc2', 'learning' => '#17803f'][$article->shelf] }}" aria-hidden="true">{{ __("play.shelves.{$article->shelf}.picture") }}</span>
    <span class="in">
      <span class="eyebrow">{{ __("discover.topics.{$article->shelf}.{$article->topic}") }}</span>
      <span class="name">{{ $article->title }}</span>
      @if ($article->summary)<span class="desc">{{ $article->summary }}</span>@endif
      @if ($article->when() || $article->place)
        <span class="meta">{{ implode(' · ', array_filter([$article->when(), $article->place])) }}</span>
      @endif
      @if (auth()->user()->isSteward())
        @if ($article->isFlagged())<span class="tag flagged">{{ __('packs.flagged') }}</span>
        @elseif ($article->status === 'pending')<span class="tag">{{ __('packs.waiting') }}</span>
        @elseif ($article->review_state === 'unreviewed')<span class="tag">{{ __('packs.not_reviewed') }}</span>@endif
      @endif
    </span>
  </a>
</li>
