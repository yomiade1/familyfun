@extends('layouts.app')

@php
    $me = auth()->user();
    $hall = __('village.hall');
@endphp

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('village.eyebrow') }}</p>
    <h1>{{ __('village.heading') }}</h1>
    <p class="muted v-intro">{{ __('village.intro') }}</p>
  </header>

  @if ($unread)
    <p class="card unread-note" id="village-unread"><span aria-hidden="true">📬</span> <b>{{ trans_choice('village.unread', $unread, ['count' => $unread]) }}</b> <a class="btn sm" href="/village/inbox">{{ __('village.unread_action') }}</a></p>
  @endif

  <div class="scene-wrap" id="scene-wrap" tabindex="0" role="group" aria-label="{{ __('village.scene_wrap') }}" hidden></div>
  <noscript><p class="card muted">{{ __('village.no_script') }}</p></noscript>
  <p class="v-net muted small" id="v-net" role="status" hidden></p>

  <section class="card here" id="here" aria-live="polite">
    <span class="av lg" aria-hidden="true">{{ $me->avatarEmoji() }}</span>
    <div><h2>{{ __('village.walking') }}</h2><p class="muted">{{ __('village.walking_body') }}</p></div>
  </section>

  @if ($places->isEmpty())
    <p class="muted">{{ __('village.no_homes') }}</p>
  @endif

  <div class="two v-lists">
    <section aria-labelledby="v-places">
      <div class="sec-h"><h2 id="v-places">{{ __('village.places') }}</h2><p>{{ __('village.places_sub') }}</p></div>
      <ul class="v-places" id="places">
        <li class="card v-place" data-place="hall">
          <span class="av lg" aria-hidden="true">🏛️</span>
          <div class="v-in">
            <h3>{{ $hall }}</h3>
            <p class="muted small">{{ __('village.hall_body') }}</p>
            <div class="v-acts">
              <button class="btn sm plain" type="button" data-walk="hall" aria-label="{{ __('village.go_label', ['place' => $hall]) }}" hidden>{{ __('village.go') }}</button>
              <a class="btn sm" href="/play">{{ __('village.host') }}</a>
            </div>
          </div>
        </li>
        @foreach ($places as $p)
          @php $h = $p['home']; $names = $p['residents']->pluck('name')->join(__('village.and')); @endphp
          <li class="card v-place" data-place="{{ $h->id }}">
            <span class="av lg" aria-hidden="true">🏠</span>
            <div class="v-in">
              <h3>{{ $h->name }} <span class="muted small">· {{ $h->city }}</span></h3>
              <p class="muted small">{{ $names !== '' ? __('village.residents', ['names' => $names]) : __('village.residents_none') }}</p>
              <p class="muted small">{{ $p['night'] ? '🌙' : '☀️' }} <span data-clock="{{ $h->timezone }}">{{ $p['time'] }}</span></p>
              <div class="v-acts">
                <button class="btn sm plain" type="button" data-walk="{{ $h->id }}" aria-label="{{ __('village.go_label', ['place' => $h->name]) }}" hidden>{{ __('village.go') }}</button>
                <form method="post" action="/village/knock" class="knock-form">
                  @csrf
                  <input type="hidden" name="home" value="{{ $h->id }}"/>
                  <button class="btn sm" aria-label="{{ __('village.knock_label', ['home' => $h->name]) }}">{{ __('village.knock') }}</button>
                </form>
                <a class="btn sm plain" href="/village/note/{{ $h->id }}" aria-label="{{ __('village.note_label', ['home' => $h->name]) }}">{{ __('village.note') }}</a>
              </div>
            </div>
          </li>
        @endforeach
      </ul>
    </section>

    <section aria-labelledby="v-people">
      <div class="sec-h"><h2 id="v-people">{{ __('village.people') }}</h2><p>{{ __('village.people_sub') }}</p></div>
      @if ($others->isEmpty())
        <p class="muted">{{ __('village.people_empty') }}</p>
      @else
        <ul class="v-people" id="folk-list">
          @foreach ($others as $o)
            @php $on = in_array($o->id, $present, true); @endphp
            <li class="v-person @unless ($on) away @endunless" data-person="{{ $o->id }}">
              <span class="av" aria-hidden="true">{{ $o->avatarEmoji() }}</span>
              <span class="v-who"><b>{{ $o->name }}</b><span class="muted small">{{ $o->home?->active ? $o->home->name : __('village.no_home') }} · <span data-status>{{ $on ? __('village.here_now') : __('village.not_here') }}</span></span></span>
              <button class="btn sm plain" type="button" data-walk-to="{{ $o->id }}" aria-label="{{ __('village.walk_over_label', ['name' => $o->name]) }}" hidden @unless ($on) disabled @endunless>{{ __('village.walk_over') }}</button>
            </li>
          @endforeach
        </ul>
      @endif
      <p class="v-inbox"><a class="btn sm plain" href="/village/inbox">📬 {{ __('village.inbox.link') }}</a></p>
    </section>
  </div>

  <script type="application/json" id="ff-village">@json($boot, JSON_UNESCAPED_UNICODE)</script>
  <script src="{{ \App\Support\Asset::url('app/village.js') }}" defer></script>
@endsection
