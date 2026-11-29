{{-- The quiz editor: name, shelf, picture, seconds, and the questions with where each comes from. --}}
@extends('layouts.app', ['title' => __('studio.edit_title')])

@section('content')
  <header class="page-h">
    <p class="eyebrow"><a href="/studio">{{ __('studio.back') }}</a></p>
    <h1>{{ __('studio.edit_title') }}</h1>
    <p class="muted">{{ __('studio.draft_note') }}</p>
  </header>

  <form class="form" method="post" action="/studio/{{ $pack->id }}" id="quiz" data-autosave="/studio/{{ $pack->id }}/draft" novalidate>
    @csrf
    @method('put')
    @if ($errors->any())
      <div class="errors" role="alert" tabindex="-1" id="errors">
        <p>{{ __('studio.errors_heading') }}</p>
        <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </div>
    @endif
    <div class="card form cols">
      <div class="field">
        <label for="title">{{ __('studio.name') }}</label>
        <input class="inp" id="title" name="title" maxlength="{{ config('familyfun.pack_title_max') }}" placeholder="{{ __('studio.name_placeholder') }}" value="{{ $data['title'] }}" autocomplete="off" @error('title') aria-invalid="true" @enderror/>
      </div>
      <div class="field">
        <label for="shelf">{{ __('studio.shelf') }}</label>
        <select class="inp" id="shelf" name="shelf">
          @foreach ($shelves as $shelf)
            <option value="{{ $shelf }}" @selected($data['shelf'] === $shelf)>{{ __("play.shelves.$shelf.title") }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="cover">{{ __('studio.cover') }}</label>
        <select class="inp" id="cover" name="cover">
          @foreach (config('familyfun.covers') as $cover)
            <option @selected($data['cover'] === $cover)>{{ $cover }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="seconds">{{ __('studio.seconds') }}</label>
        <select class="inp" id="seconds" name="seconds">
          @foreach (config('familyfun.seconds') as $s)
            <option @selected($data['seconds'] === $s)>{{ $s }}</option>
          @endforeach
        </select>
      </div>
      <div class="field wide">
        <label for="description">{{ __('studio.description') }}</label>
        <input class="inp" id="description" name="description" maxlength="{{ config('familyfun.pack_description_max') }}" value="{{ $data['description'] }}" autocomplete="off"/>
      </div>
    </div>

    <div id="qs" class="form">
      @foreach ($data['questions'] as $i => $q)
        @include('studio.question', ['i' => $i, 'q' => $q, 'shelf' => $data['shelf']])
      @endforeach
    </div>
    <template id="q-template">@include('studio.question', ['i' => '#', 'q' => app(\App\Support\Packs::class)->blankQuestion(), 'shelf' => $data['shelf']])</template>

    <div class="bar-acts sticky-acts">
      <button type="submit" name="intent" value="add" class="btn plain" data-act="q-add"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('studio.add_question') }}</button>
      <button type="submit" name="intent" value="publish" class="btn" id="save"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg>{{ $saveLabel }}</button>
      <button type="submit" name="intent" value="draft" class="btn plain">{{ __('studio.save_draft') }}</button>
      <span class="muted" id="autosave" role="status" aria-live="polite"></span>
    </div>
  </form>
  @if (auth()->user()->isGrownUp())
    <p><a href="{{ config('familyfun.table_url') }}" target="_blank" rel="noopener noreferrer">{{ __('studio.table') }}</a> <span class="muted fine">{{ __('studio.table_help') }}</span></p>
  @endif

  <script type="application/json" id="studio-data">@json($studioData)</script>
  <script src="{{ \App\Support\Asset::url('app/studio.js') }}" defer></script>
@endsection
