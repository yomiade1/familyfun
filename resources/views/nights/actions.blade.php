{{-- What a person can do with a game night: be reminded, open the lobby (its host), change or remove it. --}}
@php $me = auth()->user(); @endphp
<div class="bar-acts night-acts">
  @if ($reminded)
    <form method="post" action="/nights/{{ $night->id }}/remind" data-remind="off">
      @csrf @method('delete')
      <button class="btn sm plain">{{ __('nights.remind.stop') }}</button>
    </form>
    <a class="btn sm plain" href="/nights/{{ $night->id }}/calendar" download>{{ __('nights.remind.again') }}</a>
  @else
    <form method="post" action="/nights/{{ $night->id }}/remind" data-remind="on" data-calendar="/nights/{{ $night->id }}/calendar" data-stop="{{ __('nights.remind.stop') }}" data-done="{{ __('nights.remind.on') }}">
      @csrf
      <button class="btn sm">{{ __('nights.remind.button') }}</button>
    </form>
  @endif
  @if ($night->isHostableBy($me) && $start->copy()->subMinutes(\App\Support\GameNights::BANNER_MINUTES)->lte(now()))
    @include('nights.host', ['night' => $night])
  @endif
  @if ($night->isEditableBy($me))
    <a class="btn sm plain" href="/nights/{{ $night->id }}/edit">{{ __('nights.edit') }}</a>
    <form method="post" action="/nights/{{ $night->id }}">
      @csrf @method('delete')
      <button class="btn sm plain" aria-label="{{ __('nights.remove_label', ['title' => $night->title]) }}"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg></button>
    </form>
  @endif
</div>
