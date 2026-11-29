{{-- The Studio: your own quizzes, children's quizzes waiting for you, and loading a quiz file. --}}
@extends('layouts.app')

@section('content')
  @php $me = auth()->user(); @endphp
  <header class="page-h">
    <p class="eyebrow">{{ __('studio.eyebrow') }}</p>
    <h1>{{ __('studio.title') }}</h1>
    <p class="muted">{{ $me->isChild() ? __('studio.intro_child') : __('studio.intro') }}</p>
  </header>

  <div class="bar-acts">
    <form method="post" action="/studio">
      @csrf
      <button class="btn" type="submit" id="new-quiz"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('studio.new') }}</button>
    </form>
    @if ($me->isGrownUp())
      <a class="btn plain" href="{{ config('familyfun.table_url') }}" target="_blank" rel="noopener noreferrer">{{ __('studio.table') }}</a>
    @endif
  </div>

  @if ($waiting->isNotEmpty())
    <section aria-labelledby="waiting-title" class="studio-sec">
      <div class="sec-h"><h2 id="waiting-title">{{ __('studio.waiting_for_you') }}</h2><p>{{ __('studio.waiting_for_you_help') }}</p></div>
      <ul class="mine">
        @foreach ($waiting as $pack)
          <li class="card">
            <span class="pic" aria-hidden="true">{{ $pack->cover }}</span>
            <div class="body">
              <b>{{ $pack->title }}</b>
              <span class="meta">{{ __("play.shelves.{$pack->shelf}.title") }} · {{ trans_choice('studio.questions_count', $pack->questions_count, ['count' => $pack->questions_count]) }} · {{ __('studio.by', ['name' => $pack->author?->name]) }}</span>
            </div>
            <div class="acts">
              <a class="btn sm plain" href="/practice/{{ $pack->id }}">{{ __('studio.practise') }}</a>
              <form method="post" action="/studio/{{ $pack->id }}/approve">@csrf<button class="btn sm" type="submit" aria-label="{{ __('studio.approve_label', ['title' => $pack->title]) }}">{{ __('studio.approve') }}</button></form>
              <form method="post" action="/studio/{{ $pack->id }}/reject">@csrf<button class="btn sm plain" type="submit" aria-label="{{ __('studio.reject_label', ['title' => $pack->title]) }}">{{ __('studio.reject') }}</button></form>
            </div>
          </li>
        @endforeach
      </ul>
    </section>
  @endif

  <section aria-labelledby="mine-title" class="studio-sec">
    <div class="sec-h"><h2 id="mine-title">{{ __('studio.mine') }}</h2></div>
    @if ($mine->isEmpty())
      <p class="muted">{{ __('studio.mine_none') }}</p>
    @else
      <ul class="mine">
        @foreach ($mine as $pack)
          @php $title = $pack->title ?: __('studio.untitled'); @endphp
          <li class="card" data-pack="{{ $pack->id }}">
            <span class="pic" aria-hidden="true">{{ $pack->cover }}</span>
            <div class="body">
              <b>{{ $title }}</b>
              <span class="meta">{{ __("play.shelves.{$pack->shelf}.title") }} · {{ trans_choice('studio.questions_count', $pack->questions_count, ['count' => $pack->questions_count]) }}</span>
              @php $state = $pack->isFlagged() ? 'flagged' : $pack->status; @endphp
              <span class="tag st-{{ $state }}">{{ __("studio.status.$state") }}</span>
            </div>
            <div class="acts">
              <a class="btn sm" href="/studio/{{ $pack->id }}" aria-label="{{ __('studio.edit_label', ['title' => $title]) }}">{{ __('studio.edit') }}</a>
              @if ($pack->isPublished())
                <a class="btn sm plain" href="/practice/{{ $pack->id }}">{{ __('studio.practise') }}</a>
              @endif
              @unless ($pack->starter)
                <form method="post" action="/studio/{{ $pack->id }}">@csrf @method('delete')<button class="btn sm plain" type="submit" aria-label="{{ __('studio.delete_label', ['title' => $title]) }}"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg></button></form>
              @endunless
            </div>
          </li>
        @endforeach
      </ul>
    @endif
  </section>

  @if ($me->isGrownUp())
    <section aria-labelledby="articles-title" class="studio-sec">
      <div class="sec-h"><h2 id="articles-title">{{ __('discover.editor.mine') }}</h2><p>{{ __('discover.editor.new_help') }}</p></div>
      <form method="post" action="/studio/articles" class="bar-acts">
        @csrf
        <button class="btn plain" type="submit" id="new-article"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('discover.editor.new') }}</button>
      </form>
      @if ($articles->isEmpty())
        <p class="muted">{{ __('discover.editor.mine_none') }}</p>
      @else
        <ul class="mine">
          @foreach ($articles as $article)
            @php $title = $article->title ?: __('studio.untitled'); $state = $article->isFlagged() ? 'flagged' : $article->status; @endphp
            <li class="card" data-article="{{ $article->id }}">
              <span class="pic" aria-hidden="true">{{ __("play.shelves.{$article->shelf}.picture") }}</span>
              <div class="body">
                <b>{{ $title }}</b>
                <span class="meta">{{ __("play.shelves.{$article->shelf}.title") }} · {{ __("discover.topics.{$article->shelf}.{$article->topic}") }}</span>
                <span class="tag st-{{ $state }}">{{ __("studio.status.$state") }}</span>
              </div>
              <div class="acts">
                <a class="btn sm" href="/studio/articles/{{ $article->id }}" aria-label="{{ __('studio.edit_label', ['title' => $title]) }}">{{ __('studio.edit') }}</a>
                @if ($article->isPublished())
                  <a class="btn sm plain" href="/discover/{{ $article->id }}">{{ __('discover.read') }}</a>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section aria-labelledby="import-title" class="card form studio-sec import">
      <h2 id="import-title">{{ __('studio.import') }}</h2>
      <p class="muted">{{ __('studio.import_help') }}</p>
      @error('file')
        <div class="errors" role="alert" id="import-errors"><ul>@foreach ($errors->get('file') as $m)<li>{{ $m }}</li>@endforeach</ul></div>
      @enderror
      <form method="post" action="/studio/import" enctype="multipart/form-data" class="bar-acts">
        @csrf
        <div class="field">
          <label for="import-file">{{ __('studio.import_file') }}</label>
          <input class="inp" id="import-file" name="file" type="file" accept="application/json,.json" required/>
        </div>
        <button class="btn plain" type="submit">{{ __('studio.import_go') }}</button>
      </form>
    </section>
  @endif
@endsection
