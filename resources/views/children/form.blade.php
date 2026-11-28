@php
    $editing = $child->exists;
    $avatar = old('avatar', $child->avatar);
    $home = (string) old('home_id', $child->home_id);
    $fieldError = fn (string $f) => $errors->has($f) ? 'aria-invalid=true aria-describedby='.$f.'-error' : '';
    $heading = $editing ? __('children.edit_title', ['name' => $child->name]) : __('children.new_title');
@endphp
@extends('layouts.app', ['title' => $heading])

@section('content')
  <header class="page-h">
    <h1>{{ $heading }}</h1>
  </header>

  <form class="card form child-form" method="post" action="{{ $editing ? '/children/'.$child->id : '/children' }}" novalidate>
    @csrf
    @if ($editing) @method('put') @endif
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
    <div class="field">
      <label for="name">{{ __('children.name') }}</label>
      <input class="inp" id="name" name="name" maxlength="{{ config('familyfun.person_name_max') }}" required autocomplete="off" value="{{ old('name', $child->name) }}" {!! $fieldError('name') !!}/>
      <span class="hint">{{ __('children.name_hint') }}</span>
      @error('name')<span class="err" id="name-error">{{ $message }}</span>@enderror
    </div>
    <fieldset class="avatars">
      <legend>{{ __('children.avatar') }}</legend>
      @foreach (config('familyfun.avatars') as $key => $emoji)
        <label title="{{ __("avatars.$key") }}"><input type="radio" name="avatar" value="{{ $key }}" aria-label="{{ __("avatars.$key") }}" @checked($avatar === $key)/><span aria-hidden="true">{{ $emoji }}</span></label>
      @endforeach
    </fieldset>
    <div class="form two-cols">
      <div class="field">
        <label for="birth_year">{{ __('children.birth_year') }}</label>
        <input class="inp" id="birth_year" name="birth_year" inputmode="numeric" maxlength="4" autocomplete="off" value="{{ old('birth_year', $child->birth_year) }}" {!! $fieldError('birth_year') !!}/>
        <span class="hint">{{ __('children.birth_year_hint') }}</span>
        @error('birth_year')<span class="err" id="birth_year-error">{{ $message }}</span>@enderror
      </div>
      @if ($homes->isNotEmpty())
        <div class="field">
          <label for="home_id">{{ __('children.home') }}</label>
          <select class="inp" id="home_id" name="home_id" {!! $fieldError('home_id') !!}>
            <option value="">{{ __('children.no_home') }}</option>
            @foreach ($homes as $h)
              <option value="{{ $h->id }}" @selected($home === (string) $h->id)>{{ $h->name }} · {{ $h->city }}</option>
            @endforeach
          </select>
          @error('home_id')<span class="err" id="home_id-error">{{ $message }}</span>@enderror
        </div>
      @endif
    </div>
    <div class="bar-acts">
      <button class="btn" type="submit">{{ __('children.save') }}</button>
      <a class="btn plain" href="/children">{{ __('children.cancel') }}</a>
    </div>
  </form>
@endsection
