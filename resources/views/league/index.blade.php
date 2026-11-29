@extends('layouts.app')

@php
    $me = auth()->user();
    $scored = $players->contains(fn ($r) => $r['points'] > 0);
    $top = max(1, (int) $houses->max('points'));
    $earned = $badges->whereNotNull('at')->count();
@endphp

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('league.eyebrow', ['season' => $season['label']]) }}</p>
    <h1>{{ __('league.title') }}</h1>
    <p class="muted lg-intro">{{ __('league.intro') }}</p>
    <p class="muted small lg-intro">{{ __('league.how') }}</p>
  </header>

  @if (count($seasons) > 1 || ! $current)
    <nav class="seasons" aria-label="{{ __('league.season.nav') }}">
      <ul>
        @foreach ($seasons as $s)
          <li><a class="chip" href="/league{{ $loop->first ? '' : '?season='.$s['key'] }}" @if ($s['key'] === $season['key']) aria-current="page" @endif>{{ $loop->first ? __('league.season.current') : $s['label'] }}</a></li>
        @endforeach
      </ul>
    </nav>
  @endif
  @unless ($current)
    <p class="muted past-note">{{ __('league.season.past', ['season' => $seasons[0]['label']]) }} <a href="/league">{{ __('league.season.see_current') }}</a></p>
  @endunless

  <div class="two">
    <section aria-labelledby="lg-p">
      <div class="sec-h"><h2 id="lg-p">{{ __('league.players') }}</h2></div>
      @unless ($scored)
        <p class="muted lg-empty">{{ $current ? __('league.empty') : __('league.empty_past') }}</p>
      @endunless
      <ol class="rank num" id="players">
        @foreach ($players as $row)
          @php
            $p = $row['person'];
            $mine = $p->id === $me->id;
          @endphp
          <li class="{{ $mine ? 'is-me' : '' }}">
            <span class="pos"><span aria-hidden="true">{{ $scored && $row['points'] > 0 && $row['rank'] <= 3 ? __("league.medal.{$row['rank']}") : $row['rank'] }}</span><span class="sr-only">{{ __('league.place', ['rank' => $row['rank']]) }}</span></span>
            <span class="av" aria-hidden="true">{{ $p->avatarEmoji() }}</span>
            <span class="lg-who"><span class="nm">{{ $mine ? __('league.you', ['name' => $p->name]) : $p->name }}</span><br/><span class="pl">{{ $p->home?->active ? $p->home->name : __('league.no_home') }} · {{ trans_choice('league.games', $row['games'], ['count' => $row['games']]) }}</span></span>
            <span class="pts">{{ \Illuminate\Support\Number::format($row['points']) }}<span class="sr-only"> {{ trans_choice('league.points_word', $row['points']) }}</span></span>
          </li>
        @endforeach
      </ol>
    </section>

    <div class="lg-side">
      <section aria-labelledby="lg-h">
        <div class="sec-h"><h2 id="lg-h">{{ __('league.houses') }}</h2></div>
        @if ($houses->isEmpty())
          <p class="muted">{{ __('league.no_houses') }}</p>
        @else
          <ol class="rank num" id="houses">
            @foreach ($houses as $row)
              @php $people = trans_choice('league.house_people', $row['people'], ['count' => $row['people']]); @endphp
              <li class="{{ $me->home_id === $row['home']->id ? 'is-me' : '' }}">
                <span class="pos"><span class="sr-only">{{ __('league.place_word') }} </span>{{ $row['rank'] }}</span>
                <span class="lg-who"><span class="nm">{{ $row['home']->name }}</span> <span class="pl">· {{ $people }}</span>
                  <span class="meter" aria-hidden="true"><i style="width:{{ $row['points'] > 0 ? max(2, (int) round($row['points'] / $top * 100)) : 0 }}%"></i></span></span>
                <span class="pts">{{ \Illuminate\Support\Number::format($row['points']) }}<span class="sr-only"> {{ __('league.average_word') }}</span></span>
              </li>
            @endforeach
          </ol>
        @endif
      </section>

      <section aria-labelledby="lg-b">
        <div class="sec-h"><h2 id="lg-b">{{ __('league.your_badges') }}</h2><p>{{ trans_choice('league.badges_count', $earned, ['count' => $earned, 'total' => $badges->count()]) }}</p></div>
        <ul class="badges" id="badges">
          @foreach ($badges as $b)
            @php $badge = $b['badge']; @endphp
            <li class="card {{ $b['at'] ? '' : 'locked' }}" data-badge="{{ $badge->key }}">
              <span class="pic" aria-hidden="true">{{ $badge->icon }}</span>
              <b>{{ $badge->name() }}</b>
              <small>@if ($b['at'])<span class="sr-only">{{ __('league.earned_sr') }} </span>{{ $badge->rule() }}@else{{ __('league.locked', ['rule' => $badge->rule()]) }}@endif</small>
            </li>
          @endforeach
        </ul>
      </section>
    </div>
  </div>
@endsection
