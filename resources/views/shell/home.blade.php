@extends('layouts.app')

@section('content')
  <section class="hero nightbox" aria-labelledby="hi">
    <p class="eyebrow">{{ __('shell.private_space', ['family' => $settings->familyName()]) }}</p>
    <h1 id="hi">{{ $greeting }}</h1>
    <p class="muted">{{ __('shell.welcome') }}</p>
  </section>

  @include('shell.panel', ['screen' => 'home'])

  @if (auth()->user()->isSteward())
    <section class="card soon" aria-labelledby="steward-title">
      <span class="pic" aria-hidden="true">🔑</span>
      <h2 id="steward-title">{{ __('shell.steward_card.title') }}</h2>
      <p class="muted">{{ __('shell.steward_card.body') }}</p>
      <a class="btn" href="/steward">{{ __('shell.steward_card.action') }}</a>
    </section>
  @endif
@endsection
