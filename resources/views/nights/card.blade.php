{{-- One game night in the list: when it is in every home, and what you can do. --}}
@php $night = $row['night']; @endphp
<li class="card night-card">
  <div class="sec-h">
    <h2>{{ $night->title }}</h2>
    @if ($row['on'])<span class="tag live">{{ __('nights.on_now') }}</span>@else<span class="tag">{{ $night->isWeekly() ? __('nights.weekly') : __('nights.once') }}</span>@endif
  </div>
  <p><b>{{ __('nights.next.your_time', ['when' => $row['mine']]) }}</b></p>
  <p class="muted">{{ __('nights.hosted_by', ['name' => $night->creator->name]) }} · {{ $night->pack ? __('nights.with_pack', ['cover' => $night->pack->cover, 'title' => $night->pack->title]) : __('nights.no_pack') }}</p>
  @if (count($row['homes']))
    <ul class="zones">
      @foreach ($row['homes'] as $t)
        <li><b>{{ $t['home'] }}</b> {{ $t['when'] }}</li>
      @endforeach
    </ul>
  @endif
  @include('nights.actions', ['night' => $night, 'start' => $row['start'], 'reminded' => $row['reminded']])
</li>
