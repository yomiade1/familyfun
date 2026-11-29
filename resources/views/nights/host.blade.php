{{-- The host opens the lobby: with the night's quiz, or one chosen here. --}}
<form class="host-night" method="post" action="/nights/{{ $night->id }}/host">
  @csrf
  @if (! $night->pack || ! $night->pack->isPublished())
    <label class="sr-only" for="host-pack-{{ $night->id }}">{{ __('nights.host.pack') }}</label>
    <select class="inp" id="host-pack-{{ $night->id }}" name="pack" required>
      <option value="">{{ __('nights.host.choose') }}</option>
      @foreach (app(\App\Support\GameNights::class)->packChoices() as $p)
        <option value="{{ $p->id }}">{{ $p->cover }} {{ $p->title }}</option>
      @endforeach
    </select>
  @endif
  <button class="btn sm gold" aria-label="{{ __('nights.banner.open_label', ['title' => $night->title]) }}">{{ __('nights.host.button') }}<svg class="ic" aria-hidden="true"><use href="#i-go"/></svg></button>
</form>
