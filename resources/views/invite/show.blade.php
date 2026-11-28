{{-- An adult's invitation link: choose a picture and a PIN. --}}
@php
    $avatar = old('avatar', $person->avatar);
    $fieldError = fn (string $f) => $errors->has($f) ? 'aria-invalid=true aria-describedby='.$f.'-error' : '';
@endphp
@extends('layouts.plain', ['title' => __('invite.title'), 'class' => 'setup'])

@section('content')
  <div class="inner">
    <header class="head">
      @include('partials.logo')
      <p class="eyebrow">{{ $settings->familyName() }}</p>
      <h1>{{ __('invite.heading', ['name' => $person->name]) }}</h1>
      <p class="muted">{{ __('invite.intro', ['family' => $settings->familyName()]) }}</p>
    </header>

    <form class="form" id="invite-form" method="post" action="/invite/{{ $token }}" novalidate>
      @csrf
      @if ($errors->any())
        <div class="errors" role="alert" tabindex="-1" id="errors">
          <p>{{ __('setup.errors_heading') }}</p>
          <ul>
            @foreach ($errors->all() as $message)
              <li>{{ $message }}</li>
            @endforeach
          </ul>
        </div>
      @endif
      <section class="card" aria-labelledby="you-h">
        <h2 id="you-h">{{ __('invite.you') }}</h2>
        <fieldset class="avatars">
          <legend>{{ __('invite.avatar') }}</legend>
          @foreach (config('familyfun.avatars') as $key => $emoji)
            <label title="{{ __("avatars.$key") }}"><input type="radio" name="avatar" value="{{ $key }}" aria-label="{{ __("avatars.$key") }}" @checked($avatar === $key)/><span aria-hidden="true">{{ $emoji }}</span></label>
          @endforeach
        </fieldset>
        <div class="form two-cols">
          <div class="field">
            <label for="pin">{{ __('setup.steward.pin') }}</label>
            <input class="inp" id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" minlength="4" maxlength="6" required autocomplete="new-password" {!! $fieldError('pin') !!}/>
            <span class="hint">{{ __('invite.pin_hint') }}</span>
            @error('pin')<span class="err" id="pin-error">{{ $message }}</span>@enderror
          </div>
          <div class="field">
            <label for="pin_confirmation">{{ __('setup.steward.pin_confirm') }}</label>
            <input class="inp" id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{4,6}" minlength="4" maxlength="6" required autocomplete="new-password"/>
          </div>
        </div>
      </section>
      <div class="bar-acts">
        <button class="btn gold big" type="submit">{{ __('invite.submit') }} <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
      </div>
      <p class="muted">{{ __('invite.remember') }}</p>
    </form>
    <div class="weave" aria-hidden="true"></div>
  </div>
@endsection
