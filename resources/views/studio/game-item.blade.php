{{--
  The steward's editor for one item of a Bible or Message game (Milestone
  11): the fields that game needs, with the Studio's sermon picker (and exact
  quotes) or Scripture picker. Saving puts it in the game at once.
--}}
@extends('layouts.app', ['title' => $item ? __('made_games.steward.edit_title', ['game' => $game->title]) : __('made_games.steward.new_title', ['game' => $game->title])])

@section('content')
  @php
    $parts = \App\Support\Scripture::parse($data['scripture'] ?? null);
    $quoted = in_array($kind, \App\Support\GameItems::QUOTED, true);
    $shelf = \App\Support\GameItems::KINDS[$kind];
    $sermon = ! empty($data['sermon']) ? \App\Models\Sermon::query()->where('code', $data['sermon'])->first() : null;
  @endphp
  <header class="page-h">
    <p class="eyebrow"><a href="/steward/game-items">{{ __('made_games.steward.back') }}</a></p>
    <h1>{{ $item ? __('made_games.steward.edit_title', ['game' => $game->title]) : __('made_games.steward.new_title', ['game' => $game->title]) }}</h1>
    <p class="muted">{{ __('made_games.steward.intro') }}</p>
  </header>

  <form class="form" method="post" action="{{ $item ? '/studio/game-items/'.$item->id : '/studio/games/'.$game->slug }}" id="game-item" novalidate>
    @csrf
    @if ($item) @method('put') @endif
    @if ($errors->any())
      <div class="errors" role="alert" tabindex="-1" id="errors">
        <p>{{ __('made_games.errors_heading') }}</p>
        <ul>@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
      </div>
    @endif

    @if ($shelf === 'message')
      <div class="card form">
        @if ($quoted)
          @include('studio.sermon-ref', ['nm' => fn (string $f) => $f, 'id' => fn (string $f) => "item-$f", 'dn' => fn (string $f) => $f, 'di' => fn (string $f) => "item-$f",
              'ref' => $data, 'attrs' => 'data-q', 'hide' => false, 'legend' => __('studio.sermon.legend')])
        @else
          @include('studio.sermon-pick', ['name' => 'sermon', 'fid' => 'item-sermon', 'value' => $data['sermon'] ?? '', 'label' => __('studio.sermon.code'), 'sermon' => $sermon, 'error' => $errors->has('sermon')])
          <p class="hint">{{ $kind === 'sermon-timeline' ? __('made_games.steward.timeline_help') : __('made_games.steward.where_help') }}</p>
        @endif
      </div>
    @else
      <fieldset class="card ref">
        <legend>{{ __('studio.scripture.legend') }}</legend>
        <div class="ref-row">
          <div class="field">
            <label for="book">{{ __('studio.scripture.book') }}</label>
            <select class="inp" id="book" name="book" @error('scripture') aria-invalid="true" @enderror>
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
    @endif

    @if ($kind === 'finish-the-quote')
      <div class="card form">
        <div class="field">
          <label for="answer">{{ __('made_games.steward.answer') }}</label>
          <input class="inp" id="answer" name="answer" maxlength="{{ \App\Support\GameItems::WORD_MAX }}" value="{{ $data['answer'] }}" autocomplete="off" aria-describedby="answer-hint" @error('answer') aria-invalid="true" @enderror/>
          <span class="hint" id="answer-hint">{{ __('made_games.steward.answer_help') }}</span>
        </div>
        <fieldset class="field">
          <legend>{{ __('made_games.steward.wrong') }}</legend>
          <div class="form two-cols">
            @foreach (range(0, 2) as $k)
              <div class="field">
                <label for="wrong-{{ $k }}">{{ __('made_games.steward.wrong_n', ['n' => $k + 1]) }}</label>
                <input class="inp" id="wrong-{{ $k }}" name="wrong[{{ $k }}]" maxlength="{{ \App\Support\GameItems::WORD_MAX }}" value="{{ $data['wrong'][$k] ?? '' }}" autocomplete="off"/>
              </div>
            @endforeach
          </div>
        </fieldset>
      </div>
    @endif

    @if (in_array($kind, ['which-sermon', 'where-preached'], true))
      <fieldset class="card form">
        <legend>{{ __('made_games.steward.others') }}</legend>
        <p class="hint">{{ $kind === 'which-sermon' ? __('made_games.steward.others_help_which') : __('made_games.steward.others_help_where') }}</p>
        @foreach (range(0, 2) as $k)
          @include('studio.sermon-pick', ['name' => "others[$k]", 'fid' => "other-$k", 'value' => $data['others'][$k] ?? '', 'label' => __('made_games.steward.other_n', ['n' => $k + 1]), 'sermon' => $others[$k] ?? null, 'error' => $errors->has('others')])
        @endforeach
      </fieldset>
    @endif

    @if ($kind === 'verse-builder')
      <div class="card form">
        <div class="field">
          <label for="text">{{ __('made_games.steward.verse_text') }}</label>
          <textarea class="inp" id="text" name="text" rows="4" maxlength="{{ \App\Support\GameItems::TEXT_MAX }}" @error('text') aria-invalid="true" @enderror>{{ $data['text'] }}</textarea>
        </div>
      </div>
    @endif

    @if ($kind === 'bible-journeys')
      <div class="card form">
        <div class="form two-cols">
          <div class="field">
            <label for="journey">{{ __('made_games.steward.journey') }}</label>
            <input class="inp" id="journey" name="journey" maxlength="60" value="{{ $data['journey'] }}" autocomplete="off" aria-describedby="journey-hint" @error('journey') aria-invalid="true" @enderror/>
            <span class="hint" id="journey-hint">{{ __('made_games.steward.journey_help') }}</span>
          </div>
          <div class="field num">
            <label for="stop">{{ __('made_games.steward.stop') }}</label>
            <input class="inp" id="stop" name="stop" type="number" inputmode="numeric" min="1" max="99" value="{{ $data['stop'] }}" @error('stop') aria-invalid="true" @enderror/>
          </div>
        </div>
        <div class="field">
          <label for="place">{{ __('made_games.steward.place') }}</label>
          <input class="inp" id="place" name="place" maxlength="60" value="{{ $data['place'] }}" autocomplete="off" @error('place') aria-invalid="true" @enderror/>
        </div>
        <div class="form two-cols">
          <div class="field">
            <label for="lat">{{ __('made_games.steward.lat') }}</label>
            <input class="inp" id="lat" name="lat" inputmode="decimal" value="{{ $data['lat'] }}" aria-describedby="pos-hint" @error('lat') aria-invalid="true" @enderror/>
          </div>
          <div class="field">
            <label for="lon">{{ __('made_games.steward.lon') }}</label>
            <input class="inp" id="lon" name="lon" inputmode="decimal" value="{{ $data['lon'] }}" aria-describedby="pos-hint"/>
          </div>
        </div>
        <span class="hint" id="pos-hint">{{ __('made_games.steward.position_help') }}</span>
        <div class="field">
          <label for="question">{{ __('made_games.steward.question') }}</label>
          <input class="inp" id="question" name="question" maxlength="{{ \App\Support\GameItems::SHORT_MAX * 2 }}" value="{{ $data['question'] }}" autocomplete="off" @error('question') aria-invalid="true" @enderror/>
        </div>
        <fieldset class="field">
          <legend>{{ __('made_games.steward.answers') }}</legend>
          <div class="ans">
            @foreach (range(0, 3) as $k)
              <label>
                <span class="sh s{{ $k }}" aria-hidden="true"><svg class="ic fill"><use href="#s{{ $k }}"/></svg></span>
                <input type="text" name="answers[{{ $k }}]" maxlength="{{ \App\Support\GameItems::SHORT_MAX }}" aria-label="{{ __('made_games.steward.answer_n', ['k' => $k + 1]) }}" value="{{ $data['answers'][$k] ?? '' }}" autocomplete="off"/>
                <input type="radio" name="correct" value="{{ $k }}" @checked((int) $data['correct'] === $k) aria-label="{{ __('made_games.steward.answer_correct', ['k' => $k + 1]) }}"/>
              </label>
            @endforeach
          </div>
        </fieldset>
      </div>
    @endif

    <div class="bar-acts sticky-acts">
      <button type="submit" class="btn" id="save"><svg class="ic" aria-hidden="true"><use href="#i-check"/></svg>{{ __('made_games.steward.save') }}</button>
    </div>
  </form>

  @if ($item)
    <form method="post" action="/studio/game-items/{{ $item->id }}">@csrf @method('delete')<button class="btn sm plain" type="submit"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg>{{ __('made_games.steward.remove') }}</button></form>
  @endif
  <p><a href="{{ config('familyfun.table_url') }}" target="_blank" rel="noopener noreferrer">{{ __('studio.table') }}</a> <span class="muted fine">{{ __('studio.table_help') }}</span></p>

  <script type="application/json" id="studio-data">@json($studioData)</script>
  <script src="{{ \App\Support\Asset::url('app/studio.js') }}" defer></script>
@endsection
