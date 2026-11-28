@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('shell.soon.eyebrow') }}</p>
    <h1>{{ __("shell.nav.$screen") }}</h1>
  </header>
  @include('shell.panel')
@endsection
