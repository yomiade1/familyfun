@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('village.form.eyebrow') }}</p>
    <h1>{{ __('village.form.title', ['home' => $home->name]) }}</h1>
    <p class="muted">{{ __('village.form.intro') }}</p>
  </header>

  <form class="card form note-form" method="post" action="/village/notes" novalidate>
    @csrf
    <input type="hidden" name="home" value="{{ $home->id }}"/>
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
    @unless ($child)
      <div class="field">
        <label for="note-text">{{ __('village.form.text') }}</label>
        <textarea class="inp" id="note-text" name="text" rows="4" maxlength="{{ \App\Support\Village::NOTE_MAX }}" aria-describedby="note-help" @if ($errors->has('text')) aria-invalid="true" @endif>{{ old('text') }}</textarea>
        <span class="hint" id="note-help">{{ __('village.form.text_help', ['max' => \App\Support\Village::NOTE_MAX]) }}</span>
      </div>
    @endunless
    @if (count($phrases))
      <fieldset class="ages phrases">
        <legend>{{ $child ? __('village.form.phrase') : __('village.form.phrase_or') }}</legend>
        @foreach ($phrases as $key => $text)
          <label><input type="radio" name="phrase" value="{{ $key }}" @checked(old('phrase') === (string) $key)/>{{ $text }}</label>
        @endforeach
      </fieldset>
    @elseif ($child)
      <p class="muted">{{ __('village.form.no_phrases') }}</p>
    @endif
    <div class="bar-acts">
      <button class="btn gold" @if ($child && ! count($phrases)) disabled @endif>{{ __('village.form.send') }}</button>
      <a class="btn plain" href="/village">{{ __('village.form.back') }}</a>
    </div>
  </form>
@endsection
