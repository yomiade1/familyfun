{{-- "Who's playing?" (the prototype's gate): grown-ups enter a PIN, children tap. --}}
@extends('layouts.plain', ['title' => __('who.title')])

@section('content')
  <div class="inner">
    @include('partials.logo')
    <div>
      <p class="eyebrow">{{ $settings->familyName() }}</p>
      <h1>{{ __('who.title') }}</h1>
    </div>
    <ul class="picker" aria-label="{{ __('who.people_label') }}">
      @foreach ($grownUps as $person)
        <li>
          @if ($me && $me->id === $person->id)
            <a href="/home" aria-current="true"><span class="av lg" aria-hidden="true">{{ $person->avatarEmoji() }}</span>{{ $person->name }}<small>{{ __('who.playing_now') }}</small></a>
          @else
            <a href="/who/{{ $person->id }}"><span class="av lg" aria-hidden="true">{{ $person->avatarEmoji() }}</span>{{ $person->name }}<small>@include('who.place', ['person' => $person]){{ __('who.needs_pin') }}</small></a>
          @endif
        </li>
      @endforeach
      @foreach ($children as $child)
        <li>
          @if ($me && $me->id === $child->id)
            <a href="/home" aria-current="true"><span class="av lg" aria-hidden="true">{{ $child->avatarEmoji() }}</span>{{ $child->name }}<small>{{ __('who.playing_now') }}</small></a>
          @else
            <form method="post" action="/who/{{ $child->id }}">
              @csrf
              <button type="submit"><span class="av lg" aria-hidden="true">{{ $child->avatarEmoji() }}</span>{{ $child->name }}<small>@include('who.place', ['person' => $child]){{ __('who.tap') }}</small></button>
            </form>
          @endif
        </li>
      @endforeach
    </ul>
    <p class="muted note"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="10.5" width="14" height="9.5" rx="2.5"/><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"/></svg> {{ __('who.private') }}</p>
    @if (! $me)
      <p class="muted note">{{ __('who.children_hint') }}</p>
    @endif
    <p class="muted note">{{ __('who.new_device') }}</p>
    @if ($me)
      <div class="bar-acts">
        <a class="btn gold" href="/home">{{ __('who.back') }}</a>
        <form method="post" action="/sign-out">
          @csrf
          <button class="btn ghost" type="submit">{{ __('who.sign_out', ['name' => $me->name]) }}</button>
        </form>
      </div>
    @endif
    <div class="weave" aria-hidden="true"></div>
  </div>
@endsection
