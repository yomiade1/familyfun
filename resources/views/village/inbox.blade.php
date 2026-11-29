@extends('layouts.app')

@section('content')
  <header class="page-h">
    <p class="eyebrow">{{ __('village.inbox.eyebrow') }}</p>
    <h1>{{ $home ? __('village.inbox.heading', ['home' => $home->name]) : __('village.inbox.title') }}</h1>
    <p class="muted">{{ $home ? __('village.inbox.intro') : __('village.inbox.no_home') }}</p>
  </header>

  @if ($home)
    @if ($notes->isEmpty())
      <p class="muted">{{ __('village.inbox.empty') }}</p>
    @else
      <ul class="feed card inbox" id="inbox">
        @foreach ($notes as $note)
          @php $from = $note->from?->name ?? __('village.inbox.someone'); @endphp
          <li class="@if (! $note->read_at) is-new @endif">
            <span class="av" aria-hidden="true">{{ $note->from?->avatarEmoji() ?? '🙂' }}</span>
            <span class="in-body">
              <b>{{ __('village.inbox.from', ['name' => $from]) }}</b>
              @if (! $note->read_at)<span class="tag live">{{ __('village.inbox.new') }}</span>@endif
              <span class="in-words">{{ $note->words() }}</span>
            </span>
            <time datetime="{{ $note->updated_at->toIso8601String() }}">{{ $note->updated_at->locale(app()->getLocale())->diffForHumans() }}</time>
            @if (auth()->user()->isSteward())
              <form method="post" action="/village/notes/{{ $note->id }}">
                @csrf
                @method('delete')
                <button class="btn sm plain" aria-label="{{ __('village.inbox.remove_label', ['name' => $from]) }}">{{ __('village.inbox.remove') }}</button>
              </form>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  @endif
  <p><a class="btn plain" href="/village">{{ __('village.form.back') }}</a></p>
@endsection
