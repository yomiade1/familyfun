@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('nights.eyebrow') }}</p>
    <h1>{{ __('nights.heading') }}</h1>
    <p class="muted">{{ __('nights.intro') }}</p>
    @if (auth()->user()->isGrownUp())
      <div class="bar-acts"><a class="btn" href="/nights/new"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('nights.plan') }}</a></div>
    @endif
  </header>

  @if ($rows->isEmpty())
    <section class="card"><p class="muted">{{ auth()->user()->isGrownUp() ? __('nights.none_grown_up') : __('nights.none_child') }}</p></section>
  @else
    <ul class="nights">
      @foreach ($rows as $row)
        @include('nights.card', ['row' => $row])
      @endforeach
    </ul>
  @endif
  <script src="{{ \App\Support\Asset::url('app/nights.js') }}" defer></script>
@endsection
