{{-- The game-night reminder (Milestone 7): from an hour before, for those who asked to be reminded and for the host. At the start it becomes a join button once the host has opened the lobby. --}}
@php
    $b = $nightBanner;
    $night = $b['night'];
    $mins = max(1, (int) ceil(($b['start']->getTimestamp() - now()->getTimestamp()) / 60));
@endphp
<aside class="night-banner nightbox" id="night-banner" aria-label="{{ __('nights.banner.label') }}"
  data-night="{{ $night->id }}" data-to="{{ $b['start']->getTimestamp() * 1000 }}" data-state="{{ $b['lobby'] ? 'join' : ($b['started'] ? 'waiting' : 'soon') }}">
  <span class="nb-ic" aria-hidden="true">🎲</span>
  <p class="nb-text">
    @if ($b['started'])
      <b>{{ __('nights.banner.now', ['title' => $night->title]) }}</b>
      @unless ($b['lobby'])<span class="nb-wait">{{ __('nights.banner.waiting') }}</span>@endunless
    @else
      <b data-nb-left>{{ __('nights.banner.soon', ['title' => $night->title, 'time' => trans_choice('nights.banner.minutes', $mins, ['count' => $mins])]) }}</b>
    @endif
  </p>
  <div class="bar-acts">
    <form method="post" action="/live/join" class="nb-join" @unless ($b['lobby']) hidden @endunless>
      @csrf
      <input type="hidden" name="code" value="{{ $b['lobby']?->code }}"/>
      <button class="btn sm gold">{{ __('nights.banner.join') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
    </form>
    @if ($b['host'] && ! $b['lobby'])
      @include('nights.host', ['night' => $night])
    @endif
  </div>
</aside>
