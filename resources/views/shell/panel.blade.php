{{-- The "coming soon" panel for a screen that is not built yet. --}}
<section class="card soon" aria-labelledby="soon-title">
  <span class="pic" aria-hidden="true">{{ $picture }}</span>
  <h2 id="soon-title">{{ __("shell.soon.$screen.title") }}</h2>
  <p class="muted">{{ __("shell.soon.$screen.body") }}</p>
  <p class="muted">{{ __('shell.soon.body') }}</p>
  @if ($screen === 'play')
    <a class="btn" href="/#games">{{ __('shell.soon.classics') }}</a>
  @endif
</section>
