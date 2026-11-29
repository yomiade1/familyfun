{{-- A quiz pack's card on the Play screen. --}}
<li class="card pack" data-text="{{ \App\Http\Controllers\PlayController::fold($pack->title.' '.$pack->description) }}" @if (! $shown) hidden @endif>
  <a href="/packs/{{ $pack->id }}">
    <span class="cover" style="--c:{{ ['bible' => '#2a1c66', 'message' => '#7a4bc2', 'learning' => '#17803f'][$pack->shelf] }}" aria-hidden="true">{{ $pack->cover }}</span>
    <span class="in">
      <span class="name">{{ $pack->title }}</span>
      @if ($pack->description)<span class="desc">{{ $pack->description }}</span>@endif
      <span class="meta">{{ trans_choice('studio.questions_count', $pack->questions_count, ['count' => $pack->questions_count]) }}</span>
      @if (auth()->user()->isSteward())
        @if ($pack->isFlagged())<span class="tag flagged">{{ __('packs.flagged') }}</span>
        @elseif ($pack->status === 'pending')<span class="tag">{{ __('packs.waiting') }}</span>
        @elseif ($pack->review_state === 'unreviewed')<span class="tag">{{ __('packs.not_reviewed') }}</span>@endif
      @endif
    </span>
  </a>
</li>
