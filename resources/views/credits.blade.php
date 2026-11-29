@extends('layouts.app', ['title' => __('credits.title')])

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('credits.eyebrow') }}</p>
    <h1>{{ __('credits.title') }}</h1>
    <p class="muted">{{ __('credits.intro') }}</p>
  </header>
  <section class="card">
    @include('partials.credits-list')
    <p class="muted fine">{{ __('credits.commit', ['commit' => config('familyfun.sermon_library.commit')]) }}</p>
  </section>
@endsection
