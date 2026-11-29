@php
    $editing = $night->exists;
    $fieldError = fn (string $f) => $formErrors->has($f) ? 'aria-invalid=true aria-describedby='.$f.'-error' : '';
@endphp
@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('nights.eyebrow') }}</p>
    <h1>{{ $title }}</h1>
    <p class="muted">{{ __('nights.intro') }}</p>
  </header>

  <form class="card form night-form" id="night-form" method="post" action="{{ $editing ? '/nights/'.$night->id : '/nights' }}" data-times="/nights/times" novalidate>
    @csrf
    @if ($editing) @method('put') @endif
    @if ($formErrors->any())
      <div class="errors" role="alert" tabindex="-1" id="errors">
        <p>{{ __('setup.errors_heading') }}</p>
        <ul>
          @foreach ($formErrors->all() as $message)
            <li>{{ $message }}</li>
          @endforeach
        </ul>
      </div>
    @endif
    <div class="field">
      <label for="title">{{ __('nights.form.name') }}</label>
      <input class="inp" id="title" name="title" maxlength="80" required autocomplete="off" value="{{ $values['title'] }}" {!! $fieldError('title') !!}/>
      <span class="hint">{{ __('nights.form.name_hint') }}</span>
      @if ($formErrors->has('title'))<span class="err" id="title-error">{{ $formErrors->first('title') }}</span>@endif
    </div>
    <fieldset class="field when">
      <legend>{{ __('nights.form.zone', ['tz' => str_replace('_', ' ', $tz)]) }}</legend>
      <div class="form two-cols">
        <div class="field">
          <label for="date">{{ __('nights.form.date') }}</label>
          <input class="inp" type="date" id="date" name="date" required value="{{ $values['date'] }}" {!! $fieldError('when') !!}/>
        </div>
        <div class="field">
          <label for="time">{{ __('nights.form.time') }}</label>
          <input class="inp" type="time" id="time" name="time" required step="300" value="{{ $values['time'] }}" {!! $fieldError('when') !!}/>
        </div>
      </div>
      @if ($formErrors->has('when'))<span class="err" id="when-error">{{ $formErrors->first('when') }}</span>@endif
    </fieldset>
    <label class="switch"><input type="checkbox" name="weekly" value="1" @checked($values['weekly'])/><span>{{ __('nights.form.weekly') }}</span></label>
    <div class="field">
      <label for="pack">{{ __('nights.form.pack') }}</label>
      <select class="inp" id="pack" name="pack" {!! $fieldError('pack') !!}>
        <option value="">{{ __('nights.form.pack_none') }}</option>
        @foreach ($packs as $p)
          <option value="{{ $p->id }}" @selected($values['pack'] === (string) $p->id)>{{ $p->cover }} {{ $p->title }}</option>
        @endforeach
      </select>
      @if ($formErrors->has('pack'))<span class="err" id="pack-error">{{ $formErrors->first('pack') }}</span>@endif
    </div>
    <section class="times-box" aria-labelledby="times-title">
      <h2 id="times-title">{{ __('nights.form.times_title') }}</h2>
      <div id="times" aria-live="polite">@include('nights.times', $times)</div>
      <button class="btn sm plain" type="submit" name="check" value="1" id="check">{{ __('nights.form.check') }}</button>
    </section>
    <div class="bar-acts">
      <button class="btn" type="submit">{{ __('nights.form.save') }}</button>
      <a class="btn plain" href="/home">{{ __('nights.form.cancel') }}</a>
    </div>
  </form>
  <script src="{{ \App\Support\Asset::url('app/nights.js') }}" defer></script>
@endsection
