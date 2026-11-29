{{-- A quiz pack: what it is, practise it, save it as a file, flag it. --}}
@extends('layouts.app')

@section('content')
  @php $me = auth()->user(); @endphp
  <header class="page-h pack-h">
    <p class="eyebrow"><a href="/play">{{ __('packs.practice.all_games') }}</a> · {{ __("play.shelves.{$pack->shelf}.title") }}</p>
    <h1><span aria-hidden="true">{{ $pack->cover }}</span> {{ $pack->title }}</h1>
    @if ($pack->description)<p class="muted">{{ $pack->description }}</p>@endif
    <p class="muted">{{ trans_choice('studio.questions_count', $count, ['count' => $count]) }} · {{ $pack->starter ? __('packs.by_starter') : __('packs.by', ['name' => $pack->author?->name]) }}</p>
    @if ($me->isSteward())
      <p>
        @if ($pack->isFlagged())<span class="tag flagged">{{ __('packs.flagged') }}</span>
        @elseif ($pack->status === 'pending')<span class="tag">{{ __('packs.waiting') }}</span>
        @elseif ($pack->review_state === 'unreviewed')<span class="tag">{{ __('packs.not_reviewed') }}</span>@endif
        @if ($hidden)<span class="tag flagged">{{ trans_choice('packs.hidden_questions', $hidden, ['count' => $hidden]) }}</span>@endif
      </p>
    @endif
  </header>

  <div class="bar-acts">
    @if ($count > 0)
      <a class="btn big" href="/practice/{{ $pack->id }}?again=1" id="practise">{{ __('packs.practise') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></a>
    @else
      <p class="muted">{{ __('packs.practice.empty') }}</p>
    @endif
    @if ($pack->isEditableBy($me))
      <a class="btn plain" href="/studio/{{ $pack->id }}">{{ __('packs.edit') }}</a>
    @endif
  </div>

  @if ($canHost)
    <section class="card host-card" aria-labelledby="host-title">
      <h2 id="host-title" class="sub-h">{{ __('live.host') }}</h2>
      <p class="muted">{{ __('live.host_help') }}</p>
      <form method="post" action="/live">
        @csrf
        <input type="hidden" name="pack" value="{{ $pack->id }}"/>
        <button class="btn gold big" id="host-live">{{ __('live.host') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
      </form>
    </section>
  @elseif ($me->isChild() && $pack->isPublished() && $pack->shelf !== 'learning')
    <p class="muted">{{ __('live.host_child_only_learning') }}</p>
  @endif

  @if ($me->isGrownUp())
    <section class="card form pack-tools">
      <div>
        <a class="btn sm plain" href="/packs/{{ $pack->id }}/export" download><svg class="ic" aria-hidden="true"><use href="#i-down"/></svg>{{ __('packs.export') }}</a>
        <p class="muted fine">{{ __('packs.export_help') }}</p>
      </div>
      @include('packs.flag', ['type' => 'pack', 'id' => $pack->id])
    </section>
  @endif
@endsection
