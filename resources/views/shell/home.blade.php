@extends('layouts.app')

@section('content')
  <section class="hero nightbox" aria-labelledby="hi">
    <p class="eyebrow">{{ __('shell.private_space', ['family' => $settings->familyName()]) }}</p>
    <h1 id="hi">{{ $greeting }}</h1>
    <p class="muted">{{ __('shell.welcome') }}</p>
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
