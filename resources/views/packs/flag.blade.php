{{-- A grown-up flags a pack or a question with a short reason. --}}
<details class="flag">
  <summary class="btn sm plain"><svg class="ic" aria-hidden="true"><use href="#i-flag"/></svg>{{ __("packs.flag.$type") }}</summary>
  <form method="post" action="/flags" class="form">
    @csrf
    <input type="hidden" name="type" value="{{ $type }}"/>
    <input type="hidden" name="id" value="{{ $id }}"/>
    <div class="field">
      <label for="flag-{{ $type }}-{{ $id }}">{{ __('packs.flag.reason') }}</label>
      <input class="inp" id="flag-{{ $type }}-{{ $id }}" name="reason" required minlength="3" maxlength="{{ config('familyfun.flag_reason_max') }}" autocomplete="off"/>
      <span class="hint">{{ __('packs.flag.reason_hint') }}</span>
    </div>
    <button class="btn sm" type="submit">{{ __('packs.flag.send') }}</button>
  </form>
</details>
