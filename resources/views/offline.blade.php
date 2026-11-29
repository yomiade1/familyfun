{{-- Shown by the service worker when a page needs the network (Milestone 12). Nobody's name or details. --}}
@extends('layouts.app')

@section('content')
  <section class="card offline-page" id="offline-page" aria-labelledby="offline-title">
    <p class="eyebrow">{{ __('offline.eyebrow') }}</p>
    <h1 id="offline-title">{{ __('offline.title') }}</h1>
    <p id="offline-why">{{ __('offline.needs.default') }}</p>
    <h2>{{ __('offline.still') }}</h2>
    <ul class="offline-list">
      <li>{{ __('offline.still_games') }}</li>
      <li>{{ __('offline.still_practice') }}</li>
      <li>{{ __('offline.still_scores') }}</li>
    </ul>
    <p class="row-btns"><a class="btn gold" href="/play">{{ __('offline.to_play') }}</a><button class="btn plain" type="button" id="offline-retry">{{ __('offline.retry') }}</button></p>
  </section>
  <script type="application/json" id="offline-data">@json(['needs' => __('offline.needs')])</script>
@endsection
