{{-- A grown-up's PIN, on a browser that remembers them. --}}
@extends('layouts.plain', ['title' => __('who.pin_title', ['name' => $person->name])])

@section('content')
  <div class="inner narrow">
    <span class="av xl" aria-hidden="true">{{ $person->avatarEmoji() }}</span>
    <div>
      <p class="eyebrow">{{ $settings->familyName() }}</p>
      <h1>{{ __('who.pin_heading', ['name' => $person->name]) }}</h1>
    </div>
    <form class="card form pin-form" method="post" action="/who/{{ $person->id }}" novalidate>
      @csrf
      @if ($errors->has('pin'))
        <p class="errors" role="alert" id="pin-error" tabindex="-1">{{ $errors->first('pin') }}</p>
      @elseif ($locked)
        <p class="errors" role="alert" id="pin-error" tabindex="-1">{{ __('who.locked', ['name' => $person->name, 'minutes' => \App\Support\PinLock::MINUTES]) }}</p>
      @endif
      <div class="field">
        <label for="pin">{{ __('who.pin_label') }}</label>
        <input class="inp pin" id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" minlength="4" maxlength="6" required autocomplete="current-password" autofocus @if ($errors->has('pin') || $locked) aria-invalid="true" aria-describedby="pin-error" @endif/>
      </div>
      <button class="btn big" type="submit">{{ __('who.pin_submit') }}</button>
    </form>
    <p class="muted note">{{ __('who.forgot') }}</p>
    <a class="btn ghost" href="/who">{{ __('who.someone_else') }}</a>
  </div>
@endsection
