{{-- The chosen time in every home, with a warning when it is late anywhere. Used by the form and by GET /nights/times. --}}
@if ($times === null)
  <p class="muted">{{ __('nights.form.times_empty') }}</p>
@elseif (count($times) === 0)
  <p class="muted">{{ __('nights.form.times_none') }}</p>
@else
  <ul class="zones">
    @foreach ($times as $t)
      <li @class(['late' => $t['late']])><b>{{ $t['home'] }}</b> <span>{{ $t['when'] }}</span>@if ($t['late'])<span class="tag">🌙 {{ __('nights.form.late') }}</span>@endif</li>
    @endforeach
  </ul>
  @if ($late)
    <p class="warn" role="note">{{ trans_choice('nights.form.late_warning', count($late), ['homes' => implode(', ', $late)]) }}</p>
  @else
    <p class="ok-note">{{ __('nights.form.all_good') }}</p>
  @endif
@endif
