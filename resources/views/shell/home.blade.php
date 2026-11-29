@extends('layouts.app')

@php
    $me = auth()->user();
    $covers = ['bible' => '#2a1c66', 'message' => '#7a4bc2', 'learning' => '#17803f'];
    $placeNames = collect($places)->pluck('name')->join(', ');
@endphp

@section('content')
  <section class="hero nightbox" aria-labelledby="hi">
    <p class="eyebrow">{{ __('shell.private_space', ['family' => $settings->familyName()]) }}</p>
    <h1 id="hi">{{ $greeting }}</h1>
    <p class="muted">
      @if ($others->isEmpty()){{ __('shell.home.alone') }}@else{{ trans_choice('shell.home.awake', $awake, ['places' => trans_choice('shell.home.places', $awakeCities, ['count' => $awakeCities])]) }}@endif
      {{ __('shell.home.join_hint') }}
    </p>
    <form class="join" method="post" action="/live/join" novalidate>
      @csrf
      <label for="join-code">{{ __('live.join.title') }}</label>
      <span class="join-row">
        <input id="join-code" name="code" inputmode="numeric" autocomplete="off" maxlength="7" placeholder="{{ __('live.join.placeholder') }}" value="{{ old('code') }}" @if (session('join_error')) aria-invalid="true" aria-describedby="join-error" @endif/>
        <button class="btn gold">{{ __('live.join.button') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
      </span>
      @if (session('join_error'))<span class="err" id="join-error" role="alert">{{ session('join_error') }}</span>@endif
    </form>
    <canvas class="globe" id="globe" role="img" aria-label="{{ count($places) ? __('shell.home.globe', ['places' => $placeNames]) : __('shell.home.globe_empty') }}"></canvas>
  </section>

  @if ($unread)
    <p class="card unread-note" id="home-unread"><span aria-hidden="true">📬</span> <b>{{ trans_choice('village.unread', $unread, ['count' => $unread]) }}</b> <a class="btn sm" href="/village/inbox">{{ __('village.unread_action') }}</a></p>
  @endif

  <div class="two">
    <section class="card next-night" aria-labelledby="gn">
      <p class="eyebrow">{{ __('nights.next.eyebrow') }}</p>
      @if ($next)
        @php $night = $next['night']; $on = $next['start']->lte(now()); $left = max(0, $next['start']->getTimestamp() - now()->getTimestamp()); @endphp
        <div class="sec-h nn-h">
          <h2 id="gn">{{ $night->title }}</h2>
          @if ($on)<span class="tag live">{{ __('nights.on_now') }}</span>@elseif ($night->isWeekly())<span class="tag">{{ __('nights.weekly') }}</span>@endif
        </div>
        @unless ($on)
          <div class="cd num" role="timer" aria-label="{{ __('nights.next.countdown_label') }}" data-to="{{ $next['start']->getTimestamp() * 1000 }}">
            <div><b data-cd="0">{{ sprintf('%02d', intdiv($left, 86400)) }}</b><span>{{ __('nights.next.days') }}</span></div>
            <div><b data-cd="1">{{ sprintf('%02d', intdiv($left, 3600) % 24) }}</b><span>{{ __('nights.next.hours') }}</span></div>
            <div><b data-cd="2">{{ sprintf('%02d', intdiv($left, 60) % 60) }}</b><span>{{ __('nights.next.mins') }}</span></div>
            <div><b data-cd="3">{{ sprintf('%02d', $left % 60) }}</b><span>{{ __('nights.next.secs') }}</span></div>
          </div>
        @endunless
        <p class="your-time"><b>{{ __('nights.next.your_time', ['when' => $next['mine']]) }}</b></p>
        <p class="muted small">{{ __('nights.hosted_by', ['name' => $night->creator->name]) }} · {{ $night->pack ? __('nights.with_pack', ['cover' => $night->pack->cover, 'title' => $night->pack->title]) : __('nights.no_pack') }}</p>
        @if (count($next['homes']))
          <p class="muted small">{{ __('nights.next.starts') }}</p>
          <ul class="zones" id="night-zones">
            @foreach ($next['homes'] as $t)
              <li><b>{{ $t['home'] }}</b> {{ $t['when'] }}</li>
            @endforeach
          </ul>
        @else
          <p class="muted small">{{ __('nights.next.no_homes') }}</p>
        @endif
        @if ($on && ($lobby = app(\App\Support\GameNights::class)->lobby($night, $next['start'])))
          <form class="bar-acts nn-join" method="post" action="/live/join">
            @csrf
            <input type="hidden" name="code" value="{{ $lobby->code }}"/>
            <button class="btn gold">{{ __('nights.banner.join') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
          </form>
        @endif
        @include('nights.actions', ['night' => $night, 'start' => $next['start'], 'reminded' => $next['reminded']])
        <p class="nn-more"><a href="/nights">{{ __('nights.all') }}</a>@if ($me->isGrownUp()) · <a href="/nights/new">{{ __('nights.plan') }}</a>@endif</p>
      @else
        <h2 id="gn">{{ __('nights.heading') }}</h2>
        <p class="muted">{{ $me->isGrownUp() ? __('nights.none_grown_up') : __('nights.none_child') }}</p>
        @if ($me->isGrownUp())
          <div class="bar-acts"><a class="btn sm" href="/nights/new"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('nights.plan') }}</a></div>
        @endif
      @endif
    </section>

    <section class="card" aria-labelledby="mo">
      <div class="sec-h"><h2 id="mo">{{ __('nights.moments.title') }}</h2></div>
      @if ($moments->isEmpty())
        <p class="muted">{{ __('nights.moments.empty') }}</p>
      @else
        <ul class="feed">
          @foreach ($moments as $m)
            <li><span class="av" aria-hidden="true">{{ $m['avatar'] }}</span><span>{{ $m['text'] }}</span><time datetime="{{ $m['at']->toIso8601String() }}">{{ $m['at']->locale(app()->getLocale())->diffForHumans() }}</time></li>
          @endforeach
        </ul>
      @endif
    </section>
  </div>

  <section aria-labelledby="on">
    <div class="sec-h"><h2 id="on">{{ __('shell.home.around') }}</h2><p>{{ __('shell.home.around_sub') }}</p></div>
    @if ($others->isEmpty())
      <p class="muted">{{ __('shell.home.around_empty') }}</p>
    @else
      <ul class="row-scroll" id="around" tabindex="0" aria-labelledby="on">
        @foreach ($others as $o)
          <li class="card who @if ($o['part'] === 'night') away @endif" data-tz="{{ $o['tz'] }}">
            <span class="av lg" aria-hidden="true">{{ $o['person']->avatarEmoji() }}</span>
            <span class="nm">{{ $o['person']->name }}</span>
            <span class="pl">{{ $o['place'] ?? __('shell.home.no_home') }} · <span data-clock>{{ $o['time'] }}</span></span>
            <span class="tag" data-part>{{ __("shell.home.part.{$o['part']}") }}</span>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  <section aria-labelledby="jb">
    <div class="sec-h"><h2 id="jb">{{ __('shell.home.start') }}</h2><a href="/play" class="see-all">{{ __('shell.home.see_all') }}</a></div>
    @if ($packs->isEmpty())
      <p class="muted">{{ __('shell.home.start_empty') }}</p>
    @else
      <ul class="grid packs start-row">
        @foreach ($packs as $pack)
          <li class="card pack">
            <a href="/packs/{{ $pack->id }}">
              <span class="cover" style="--c:{{ $covers[$pack->shelf] }}" aria-hidden="true">{{ $pack->cover }}</span>
              <span class="in">
                <span class="name">{{ $pack->title }}</span>
                @if ($pack->description)<span class="desc">{{ $pack->description }}</span>@endif
                <span class="meta">{{ __('shell.home.pack_meta', ['shelf' => __("play.shelves.{$pack->shelf}.title"), 'questions' => trans_choice('studio.questions_count', $pack->questions_count, ['count' => $pack->questions_count]), 'minutes' => max(1, (int) round($pack->questions_count * ($pack->seconds + 9) / 60))]) }}</span>
              </span>
            </a>
            <form method="post" action="/live" class="host-form">
              @csrf
              <input type="hidden" name="pack" value="{{ $pack->id }}"/>
              <button class="btn sm" aria-label="{{ __('shell.home.host_label', ['title' => $pack->title]) }}">{{ __('shell.home.host_live') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
            </form>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  @if ($me->isGrownUp())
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
        @php $flagged = $review['flagged'] + ($articleReview['flagged'] ?? 0); @endphp
        <li class="{{ $flagged ? 'hot' : '' }}"><b>{{ $flagged }}</b> {{ trans_choice('shell.review.flagged', $flagged) }}</li>
        <li><b>{{ $review['pending'] }}</b> {{ trans_choice('shell.review.pending', $review['pending']) }}</li>
        <li><b>{{ $review['unreviewed'] }}</b> {{ trans_choice('shell.review.unreviewed', $review['unreviewed']) }}</li>
        @if ($articleReview)
          @if ($articleReview['pending'])<li><b>{{ $articleReview['pending'] }}</b> {{ trans_choice('shell.review.articles_pending', $articleReview['pending']) }}</li>@endif
          <li><b>{{ $articleReview['unreviewed'] }}</b> {{ trans_choice('shell.review.articles_unreviewed', $articleReview['unreviewed']) }}</li>
        @endif
      </ul>
      <div class="bar-acts">
        <a class="btn" href="/steward/packs">{{ __('shell.review.action') }}</a>
        <a class="btn plain" href="/steward/articles">{{ __('shell.review.articles_action') }}</a>
      </div>
    </section>
  @endif

  @if ($me->isSteward())
    <section class="card soon" aria-labelledby="steward-title">
      <span class="pic" aria-hidden="true">🔑</span>
      <h2 id="steward-title">{{ __('shell.steward_card.title') }}</h2>
      <p class="muted">{{ __('shell.steward_card.body') }}</p>
      <a class="btn" href="/steward">{{ __('shell.steward_card.action') }}</a>
    </section>
  @endif

  <script type="application/json" id="home-data">@json(['places' => $places, 'parts' => __('shell.home.part')])</script>
  <script src="{{ \App\Support\Asset::url('app/globe.js') }}" defer></script>
  <script src="{{ \App\Support\Asset::url('app/home.js') }}" defer></script>
  <script src="{{ \App\Support\Asset::url('app/nights.js') }}" defer></script>
@endsection
