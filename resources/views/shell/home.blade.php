@extends('layouts.app')

@section('content')
  <section class="hero nightbox" aria-labelledby="hi">
    <p class="eyebrow">{{ __('shell.private_space', ['family' => $settings->familyName()]) }}</p>
    <h1 id="hi">{{ $greeting }}</h1>
    <p class="muted">{{ __('shell.welcome') }}</p>
  </section>

  <section class="card join-card" aria-labelledby="join-title">
    <h2 id="join-title">{{ __('live.join.title') }}</h2>
    <p class="muted">{{ __('live.join.body') }}</p>
    <form class="join-row" method="post" action="/live/join" novalidate>
      @csrf
      <label class="field"><span>{{ __('live.join.label') }}</span>
        <input class="inp" id="join-code" name="code" inputmode="numeric" autocomplete="off" maxlength="7" placeholder="{{ __('live.join.placeholder') }}" value="{{ old('code') }}" @if (session('join_error')) aria-invalid="true" aria-describedby="join-error" @endif/>
      </label>
      <button class="btn">{{ __('live.join.button') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
    </form>
    @if (session('join_error'))<p class="err" id="join-error" role="alert">{{ session('join_error') }}</p>@endif
  </section>

  @include('shell.panel', ['screen' => 'home'])

  @if (auth()->user()->isGrownUp())
    <section class="card soon" aria-labelledby="children-title">
      <span class="pic" aria-hidden="true">🧒</span>
      <h2 id="children-title">{{ __('children.card_title') }}</h2>
      <p class="muted">{{ __('children.card_body') }}</p>
      <a class="btn" href="/children">{{ __('children.card_action') }}</a>
    </section>
  @endif

  @if ($review)
    <section class="card review-count" aria-labelledby="review-title" id="review">
      <span class="pic" aria-hidden="true">🔎</span>
      <h2 id="review-title">{{ __('shell.review.title') }}</h2>
      <ul class="counts">
        <li class="{{ $review['flagged'] ? 'hot' : '' }}"><b>{{ $review['flagged'] }}</b> {{ trans_choice('shell.review.flagged', $review['flagged']) }}</li>
        <li><b>{{ $review['pending'] }}</b> {{ trans_choice('shell.review.pending', $review['pending']) }}</li>
        <li><b>{{ $review['unreviewed'] }}</b> {{ trans_choice('shell.review.unreviewed', $review['unreviewed']) }}</li>
      </ul>
      <a class="btn" href="/steward/packs">{{ __('shell.review.action') }}</a>
    </section>
  @endif

  @if (auth()->user()->isSteward())
    <section class="card soon" aria-labelledby="steward-title">
      <span class="pic" aria-hidden="true">🔑</span>
      <h2 id="steward-title">{{ __('shell.steward_card.title') }}</h2>
      <p class="muted">{{ __('shell.steward_card.body') }}</p>
      <a class="btn" href="/steward">{{ __('shell.steward_card.action') }}</a>
    </section>
  @endif
@endsection
