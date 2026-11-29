{{-- The article editor (Milestone 10): title, shelf and topic, the text, references, its quiz, when and where, and a picture. --}}
@extends('layouts.app', ['title' => __('discover.editor.title')])

@section('content')
  @php $parts = \App\Support\Scripture::parse($data['scripture'] ?? null); @endphp
  <header class="page-h">
    <p class="eyebrow"><a href="/studio">{{ __('discover.editor.back') }}</a></p>
    <h1>{{ __('discover.editor.title') }}</h1>
    <p class="muted">{{ __('discover.editor.intro') }}</p>
  </header>

  <form class="form" method="post" action="/studio/articles/{{ $article->id }}" id="article" data-autosave="/studio/articles/{{ $article->id }}/draft" enctype="multipart/form-data" novalidate>
    @csrf
    @method('put')
    @if ($errors->any())
      <div class="errors" role="alert" tabindex="-1" id="errors">
        <p>{{ __('studio.errors_heading') }}</p>
        <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </div>
    @endif

    <div class="card form">
      <div class="field">
        <label for="title">{{ __('discover.editor.name') }}</label>
        <input class="inp" id="title" name="title" maxlength="{{ config('familyfun.article_title_max') }}" value="{{ $data['title'] }}" autocomplete="off" @error('title') aria-invalid="true" @enderror/>
      </div>
      <div class="form two-cols">
        <div class="field">
          <label for="shelf">{{ __('discover.editor.shelf') }}</label>
          <select class="inp" id="shelf" name="shelf">
            @foreach ($shelves as $shelf)
              <option value="{{ $shelf }}" @selected($data['shelf'] === $shelf)>{{ __("play.shelves.$shelf.title") }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label for="topic">{{ __('discover.editor.topic') }}</label>
          <select class="inp" id="topic" name="topic">
            @foreach ($topics as $shelf => $keys)
              @foreach ($keys as $key)
                <option value="{{ $key }}" data-shelf="{{ $shelf }}" @selected($data['shelf'] === $shelf && $data['topic'] === $key) @if ($data['shelf'] !== $shelf) hidden disabled @endif>{{ __("discover.topics.$shelf.$key") }}</option>
              @endforeach
            @endforeach
          </select>
        </div>
      </div>
      <div class="field">
        <label for="summary">{{ __('discover.editor.summary') }}</label>
        <input class="inp" id="summary" name="summary" maxlength="{{ config('familyfun.article_summary_max') }}" value="{{ $data['summary'] }}" autocomplete="off" aria-describedby="summary-hint"/>
        <span class="hint" id="summary-hint">{{ __('discover.editor.summary_hint') }}</span>
      </div>
      <div class="field">
        <label for="body">{{ __('discover.editor.body') }}</label>
        <div class="fmt-bar" role="group" aria-label="{{ __('discover.editor.format') }}" hidden data-js>
          <button type="button" class="btn sm plain" data-fmt="heading">{{ __('discover.editor.format_heading') }}</button>
          <button type="button" class="btn sm plain" data-fmt="bold">{{ __('discover.editor.format_bold') }}</button>
          <button type="button" class="btn sm plain" data-fmt="italic">{{ __('discover.editor.format_italic') }}</button>
          <button type="button" class="btn sm plain" data-fmt="list">{{ __('discover.editor.format_list') }}</button>
        </div>
        <textarea class="inp art-body-inp" id="body" name="body" maxlength="{{ config('familyfun.article_body_max') }}" aria-describedby="body-hint" @error('body') aria-invalid="true" @enderror>{{ $data['body'] }}</textarea>
        <span class="hint" id="body-hint">{{ __('discover.editor.body_hint') }} <span data-ref="message" @if ($data['shelf'] !== 'message') hidden @endif>{{ __('discover.editor.body_message_hint') }}</span></span>
      </div>
    </div>

    <fieldset class="card ref" data-ref="bible" @if ($data['shelf'] !== 'bible') hidden @endif>
      <legend>{{ __('discover.editor.scripture') }}</legend>
      <div class="ref-row">
        <div class="field">
          <label for="book">{{ __('studio.scripture.book') }}</label>
          <select class="inp" id="book" name="book">
            <option value="">{{ __('studio.scripture.choose_book') }}</option>
            @foreach ($books as $book => $chapters)
              <option value="{{ $book }}" @selected(($parts['book'] ?? null) === $book)>{{ $book }}</option>
            @endforeach
          </select>
        </div>
        <div class="field num">
          <label for="chapter">{{ __('studio.scripture.chapter') }}</label>
          <input class="inp" id="chapter" name="chapter" type="number" inputmode="numeric" min="1" max="150" value="{{ $parts['chapter'] ?? '' }}"/>
        </div>
        <div class="field num">
          <label for="verse">{{ __('studio.scripture.verse') }}</label>
          <input class="inp" id="verse" name="verse" type="number" inputmode="numeric" min="1" max="176" value="{{ $parts['verse'] ?? '' }}"/>
        </div>
        <div class="field num">
          <label for="to">{{ __('studio.scripture.to') }}</label>
          <input class="inp" id="to" name="to" type="number" inputmode="numeric" min="1" max="176" value="{{ $parts['to'] ?? '' }}"/>
        </div>
      </div>
    </fieldset>

    <section class="form" id="passages" data-ref="message" aria-labelledby="passages-title" @if ($data['shelf'] !== 'message') hidden @endif>
      <div class="sec-h"><h2 id="passages-title">{{ __('discover.editor.passages') }}</h2><p>{{ __('discover.editor.passages_help') }}</p></div>
      <div id="qs" class="form">
        @foreach ($data['passages'] as $i => $p)
          @include('studio.passage', ['i' => $i, 'p' => $p])
        @endforeach
      </div>
      <template id="q-template">@include('studio.passage', ['i' => '#', 'p' => app(\App\Support\Articles::class)->blankPassage()])</template>
      <div class="bar-acts">
        <button type="submit" name="intent" value="add" class="btn plain" data-act="q-add"><svg class="ic" aria-hidden="true"><use href="#i-plus"/></svg>{{ __('discover.editor.add_passage') }}</button>
      </div>
    </section>

    <div class="card form">
      <div class="field">
        <label for="pack">{{ __('discover.editor.quiz') }}</label>
        <select class="inp" id="pack" name="pack" aria-describedby="pack-hint" @error('pack') aria-invalid="true" @enderror>
          <option value="">{{ __('discover.editor.quiz_none') }}</option>
          @foreach ($packs->groupBy('shelf') as $shelf => $list)
            <optgroup label="{{ __("play.shelves.$shelf.title") }}">
              @foreach ($list as $pack)
                <option value="{{ $pack->id }}" @selected($data['pack'] === $pack->id)>{{ $pack->cover }} {{ $pack->status === 'draft' ? __('discover.editor.quiz_draft', ['title' => $pack->title ?: __('studio.untitled')]) : $pack->title }}</option>
              @endforeach
            </optgroup>
          @endforeach
        </select>
        <span class="hint" id="pack-hint">{{ __('discover.editor.quiz_hint') }}</span>
      </div>
    </div>

    <fieldset class="card form">
      <legend>{{ __('discover.editor.when') }}</legend>
      <p class="muted fine">{{ __('discover.editor.when_help') }}</p>
      <div class="ref-row">
        <div class="field num">
          <label for="year">{{ __('discover.editor.year') }}</label>
          <input class="inp" id="year" name="year" type="number" inputmode="numeric" min="1" max="5000" value="{{ $data['year'] ?? '' }}" @error('year') aria-invalid="true" @enderror/>
        </div>
        <div class="field num">
          <label for="era">{{ __('discover.editor.era') }}</label>
          <select class="inp" id="era" name="era">
            @foreach (['ad', 'bc'] as $era)
              <option value="{{ $era }}" @selected($data['era'] === $era)>{{ __("discover.editor.eras.$era") }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <label class="check"><input type="checkbox" name="about" value="1" @checked($data['about'])/>{{ __('discover.editor.about') }}</label>
    </fieldset>

    <fieldset class="card form">
      <legend>{{ __('discover.editor.where') }}</legend>
      <p class="muted fine">{{ __('discover.editor.where_help') }}</p>
      <div class="field" hidden data-js>
        <label for="city">{{ __('discover.editor.city') }}</label>
        <select class="inp" id="city">
          <option value="">{{ __('discover.editor.city_none') }}</option>
          @foreach ($cities as [$name, $country, $lat, $lon])
            <option value="{{ $loop->index }}" data-name="{{ $name }}" data-lat="{{ $lat }}" data-lon="{{ $lon }}">{{ $name }}, {{ $country }}</option>
          @endforeach
        </select>
      </div>
      <div class="ref-row">
        <div class="field">
          <label for="place">{{ __('discover.editor.place') }}</label>
          <input class="inp" id="place" name="place" maxlength="{{ config('familyfun.article_place_max') }}" value="{{ $data['place'] }}" autocomplete="off" @error('place') aria-invalid="true" @enderror/>
        </div>
        <div class="field num">
          <label for="lat">{{ __('discover.editor.lat') }}</label>
          <input class="inp" id="lat" name="lat" inputmode="decimal" value="{{ $data['lat'] ?? '' }}" autocomplete="off" @error('lat') aria-invalid="true" @enderror/>
        </div>
        <div class="field num">
          <label for="lon">{{ __('discover.editor.lon') }}</label>
          <input class="inp" id="lon" name="lon" inputmode="decimal" value="{{ $data['lon'] ?? '' }}" autocomplete="off"/>
        </div>
      </div>
    </fieldset>

    <fieldset class="card form">
      <legend>{{ __('discover.editor.image') }}</legend>
      <p class="muted fine">{{ __('discover.editor.image_help') }}</p>
      @if ($article->image)
        <figure class="art-pic">
          <img src="/discover/{{ $article->id }}/picture?v={{ substr(md5($article->image), 0, 8) }}" alt="{{ __('discover.editor.image_now') }}" width="{{ $article->image_width }}" height="{{ $article->image_height }}" loading="lazy"/>
        </figure>
        <label class="check"><input type="checkbox" name="remove_image" value="1"/>{{ __('discover.editor.image_remove') }}</label>
      @endif
      <div class="field">
        <label for="image">{{ __('discover.editor.image') }}</label>
        <input class="inp" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" @error('image') aria-invalid="true" @enderror/>
      </div>
      <div class="field">
        <label for="image_alt">{{ __('discover.editor.image_alt') }}</label>
        <input class="inp" id="image_alt" name="image_alt" maxlength="{{ config('familyfun.article_image_alt_max') }}" value="{{ $data['image_alt'] }}" autocomplete="off" aria-describedby="alt-hint"/>
        <span class="hint" id="alt-hint">{{ __('discover.editor.image_alt_hint') }}</span>
      </div>
    </fieldset>

    <div class="bar-acts sticky-acts">
      <button type="submit" name="intent" value="publish" class="btn" id="save"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg>{{ $saveLabel }}</button>
      <button type="submit" name="intent" value="draft" class="btn plain">{{ __('discover.editor.save_draft') }}</button>
      <span class="muted" id="autosave" role="status" aria-live="polite"></span>
    </div>
  </form>

  @unless ($article->starter)
    <form method="post" action="/studio/articles/{{ $article->id }}">@csrf @method('delete')<button class="btn sm plain" type="submit"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg>{{ __('studio.delete_label', ['title' => $data['title'] ?: __('studio.untitled')]) }}</button></form>
  @endunless
  <p><a href="{{ config('familyfun.table_url') }}" target="_blank" rel="noopener noreferrer">{{ __('studio.table') }}</a> <span class="muted fine">{{ __('studio.table_help') }}</span></p>

  <script type="application/json" id="studio-data">@json($studioData)</script>
  <script src="{{ \App\Support\Asset::url('app/studio.js') }}" defer></script>
@endsection
