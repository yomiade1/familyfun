{{-- First-run setup: shown only until setup is complete. --}}
@php
    $accent = old('accent', 'sunrise');
    $avatar = old('avatar', 'owl');
    $tz = old('timezone', '');
    $fieldError = fn (string $f) => $errors->has($f) ? 'aria-invalid=true aria-describedby='.$f.'-error' : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ \App\Support\Settings::isAccent($accent) ? $accent : 'sunrise' }}" data-lite-default="0">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<title>{{ __('setup.title') }}</title>
@include('partials.head')
</head>
<body>
<a class="skip" href="#setup-form">{{ __('common.skip') }}</a>
<main class="setup nightbox">
  <div class="inner">
    <header class="head">
      @include('partials.logo')
      <p class="eyebrow">{{ __('setup.eyebrow') }}</p>
      <h1>{{ __('setup.heading') }}</h1>
      <p class="muted">{{ __('setup.intro') }}</p>
    </header>

    <form class="form" id="setup-form" method="post" action="/setup" novalidate>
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

      <section class="card" aria-labelledby="family-h">
        <h2 id="family-h">{{ __('setup.family.heading') }}</h2>
        <div class="field">
          <label for="family_name">{{ __('setup.family.name') }}</label>
          <input class="inp" id="family_name" name="family_name" maxlength="{{ config('familyfun.family_name_max') }}" required autocomplete="off" value="{{ old('family_name') }}" {!! $fieldError('family_name') !!}/>
          <span class="hint">{{ __('setup.family.name_hint') }}</span>
          @error('family_name')<span class="err" id="family_name-error">{{ $message }}</span>@enderror
        </div>
        <fieldset class="swatches" id="accent-set">
          <legend>{{ __('setup.family.accent') }}</legend>
          @foreach (config('familyfun.accents') as $key => [$x, $y])
            <label><input type="radio" name="accent" value="{{ $key }}" @checked($accent === $key)/><i style="--x:{{ $x }};--y:{{ $y }}"></i>{{ __("accents.$key") }}</label>
          @endforeach
        </fieldset>
        <div class="field">
          <label for="timezone">{{ __('setup.family.timezone') }}</label>
          <select class="inp" id="timezone" name="timezone" required data-guess="{{ $tz === '' ? '1' : '0' }}" {!! $fieldError('timezone') !!}>
            @foreach ($timezones as $zone)
              <option value="{{ $zone }}" @selected($tz === $zone || ($tz === '' && $zone === 'UTC'))>{{ str_replace('_', ' ', $zone) }}</option>
            @endforeach
          </select>
          <span class="hint">{{ __('setup.family.timezone_hint') }}</span>
          @error('timezone')<span class="err" id="timezone-error">{{ $message }}</span>@enderror
        </div>
      </section>

      <section class="card" aria-labelledby="steward-h">
        <h2 id="steward-h">{{ __('setup.steward.heading') }}</h2>
        <p class="muted">{{ __('setup.steward.intro') }}</p>
        <div class="field">
          <label for="name">{{ __('setup.steward.name') }}</label>
          <input class="inp" id="name" name="name" maxlength="{{ config('familyfun.person_name_max') }}" required autocomplete="name" value="{{ old('name') }}" {!! $fieldError('name') !!}/>
          <span class="hint">{{ __('setup.steward.name_hint') }}</span>
          @error('name')<span class="err" id="name-error">{{ $message }}</span>@enderror
        </div>
        <fieldset class="avatars">
          <legend>{{ __('setup.steward.avatar') }}</legend>
          @foreach (config('familyfun.avatars') as $key => $emoji)
            <label title="{{ __("avatars.$key") }}"><input type="radio" name="avatar" value="{{ $key }}" aria-label="{{ __("avatars.$key") }}" @checked($avatar === $key)/><span aria-hidden="true">{{ $emoji }}</span></label>
          @endforeach
        </fieldset>
        <div class="form two-cols">
          <div class="field">
            <label for="pin">{{ __('setup.steward.pin') }}</label>
            <input class="inp" id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]{4,6}" minlength="4" maxlength="6" required autocomplete="new-password" {!! $fieldError('pin') !!}/>
            <span class="hint">{{ __('setup.steward.pin_hint') }}</span>
            @error('pin')<span class="err" id="pin-error">{{ $message }}</span>@enderror
          </div>
          <div class="field">
            <label for="pin_confirmation">{{ __('setup.steward.pin_confirm') }}</label>
            <input class="inp" id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]{4,6}" minlength="4" maxlength="6" required autocomplete="new-password"/>
          </div>
        </div>
      </section>

      <div class="bar-acts">
        <button class="btn gold big" type="submit">{{ __('setup.submit') }} <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
      </div>
      <p class="muted">{{ __('setup.private') }}</p>
    </form>
    <div class="weave" aria-hidden="true"></div>
  </div>
</main>
<script src="{{ \App\Support\Asset::url('app/setup.js') }}" defer></script>
</body>
</html>
