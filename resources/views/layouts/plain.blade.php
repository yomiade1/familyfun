{{-- A full night panel for the pages outside the family space: "Who's playing?", PINs and invitation links. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-accent="{{ $settings->accent() }}" data-lite-default="{{ $settings->dataSaverDefault() ? '1' : '0' }}">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"/>
<meta name="color-scheme" content="light dark"/>
<meta name="theme-color" content="#171034"/>
<meta name="robots" content="noindex"/>
<title>{{ __('common.title', ['page' => $title, 'family' => $settings->familyName()]) }}</title>
@include('partials.head')
</head>
<body>
<a class="skip" href="#gate">{{ __('common.skip') }}</a>
<main class="{{ $class ?? 'gate' }} nightbox" id="gate" tabindex="-1">
  @yield('content')
  @include('partials.foot')
</main>
<div id="toasts" role="status" aria-live="polite"></div>
<script type="application/json" id="ff-data">@json(['toast' => session('toast')])</script>
<script src="{{ \App\Support\Asset::url('app/gate.js') }}" defer></script>
</body>
</html>
