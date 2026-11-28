<li>
  <a class="game" href="/classic/{{ $slug }}.html">
    <span class="art" aria-hidden="true">
      @include("landing.art.{$slug}")
    </span>
    <span class="body">
      <span class="name">{{ __("landing.game.{$slug}.name") }}@if ($new) <span class="new">{{ __('landing.games.new') }}</span>@endif</span>
      <span class="desc">{{ __("landing.game.{$slug}.desc") }}</span>
      <span class="meta">{{ __("landing.game.{$slug}.meta") }}</span>
    </span>
    <svg class="go" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><use href="#chev"/></svg>
  </a>
</li>
