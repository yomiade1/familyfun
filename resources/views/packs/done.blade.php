@extends('layouts.app')

@section('content')
  <section class="practice nightbox done" aria-labelledby="done-title">
    <p class="eyebrow">{{ $pack->title }}</p>
    <h1 id="done-title">{{ $total ? __('packs.practice.done_title') : $pack->title }}</h1>
    <p class="qtext">{{ $total ? __('packs.practice.score', ['score' => $score, 'total' => $total]) : __('packs.practice.empty') }}</p>
    <div class="bar-acts">
      @if ($total)<a class="btn gold" href="/practice/{{ $pack->id }}?again=1">{{ __('packs.practice.again') }}</a>@endif
      <a class="btn ghost" href="/packs/{{ $pack->id }}">{{ __('packs.practice.back') }}</a>
      <a class="btn ghost" href="/play">{{ __('packs.practice.all_games') }}</a>
    </div>
  </section>
@endsection
