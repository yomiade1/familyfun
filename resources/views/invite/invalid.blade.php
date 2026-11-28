{{-- Any invitation link that cannot be used: expired, used, withdrawn or unknown. --}}
@extends('layouts.plain', ['title' => __('invite.invalid_title')])

@section('content')
  <div class="inner narrow">
    <span class="av xl" aria-hidden="true">🗝️</span>
    <h1>{{ __('invite.invalid_heading') }}</h1>
    <p class="muted">{{ __('invite.invalid_body', ['days' => \App\Support\Invitations::DAYS]) }}</p>
    <p class="muted">{{ __('invite.invalid_next') }}</p>
    <a class="btn gold" href="/">{{ __('invite.invalid_home', ['family' => $settings->familyName()]) }}</a>
  </div>
@endsection
