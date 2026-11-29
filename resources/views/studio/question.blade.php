{{--
  One question in the quiz editor. $i is its index, or "#" in the template
  the page script copies. Attributes with "#" in data-name, data-id and
  data-tpl are renumbered by the script; :n in a template is the number.
--}}
@php
    $n = is_int($i) ? $i + 1 : '#';
    $nm = fn (string $f) => is_int($i) ? "questions[$i][$f]" : "questions[#][$f]";
    $id = fn (string $f) => 'q'.(is_int($i) ? $i : '#').'-'.$f;
    $parts = \App\Support\Scripture::parse($q['scripture'] ?? null);
    $qErrors = is_int($i) ? collect($errors->getMessages())->filter(fn ($m, $k) => str_starts_with($k, "questions.$i."))->flatten() : collect();
@endphp
<fieldset class="card q" data-q>
  <legend class="sr-only" data-tpl="{{ __('studio.question_n', ['n' => ':n']) }}">{{ __('studio.question_n', ['n' => $n]) }}</legend>
  <input type="hidden" name="{{ $nm('id') }}" data-name="questions[#][id]" value="{{ $q['id'] ?? '' }}"/>
  <div class="q-top">
    <b aria-hidden="true" data-tpl="{{ __('studio.question_n', ['n' => ':n']) }}">{{ __('studio.question_n', ['n' => $n]) }}</b>
    <button type="submit" name="intent" value="remove-{{ is_int($i) ? $i : '#' }}" class="btn sm plain q-del" data-act="q-del" data-value-tpl="remove-:i" aria-label="{{ __('studio.remove_question', ['n' => $n]) }}" data-aria-tpl="{{ __('studio.remove_question', ['n' => ':n']) }}"><svg class="ic" aria-hidden="true"><use href="#i-bin"/></svg></button>
  </div>
  @if ($qErrors->isNotEmpty())
    <ul class="err q-errors">@foreach ($qErrors as $m)<li>{{ $m }}</li>@endforeach</ul>
  @endif
  <div class="field">
    <label class="sr-only" for="{{ $id('text') }}" data-id="q#-text" data-tpl="{{ __('studio.question', ['n' => ':n']) }}">{{ __('studio.question', ['n' => $n]) }}</label>
    <input class="inp" id="{{ $id('text') }}" data-id="q#-text" name="{{ $nm('text') }}" data-name="questions[#][text]" maxlength="{{ config('familyfun.question_max') }}" placeholder="{{ __('studio.question_placeholder') }}" value="{{ $q['text'] ?? '' }}" autocomplete="off"/>
  </div>
  <div class="ans" role="radiogroup" aria-label="{{ __('studio.answers_label', ['n' => $n]) }}" data-aria-tpl="{{ __('studio.answers_label', ['n' => ':n']) }}">
    @foreach (range(0, 3) as $k)
      <label>
        <span class="sh s{{ $k }}" aria-hidden="true"><svg class="ic fill"><use href="#s{{ $k }}"/></svg></span>
        <input type="text" name="{{ $nm('answers') }}[{{ $k }}]" data-name="questions[#][answers][{{ $k }}]" maxlength="{{ config('familyfun.answer_max') }}" placeholder="{{ $k > 1 ? __('studio.answer_optional', ['k' => $k + 1]) : __('studio.answer_n', ['k' => $k + 1]) }}" aria-label="{{ __('studio.answer_n', ['k' => $k + 1]) }}" value="{{ $q['answers'][$k] ?? '' }}" autocomplete="off"/>
        <input type="radio" name="{{ $nm('correct') }}" data-name="questions[#][correct]" value="{{ $k }}" @checked((int) ($q['correct'] ?? 0) === $k) aria-label="{{ __('studio.answer_correct', ['k' => $k + 1]) }}"/>
      </label>
    @endforeach
  </div>

  <fieldset class="ref" data-ref="bible" @if ($shelf !== 'bible') hidden @endif>
    <legend>{{ __('studio.scripture.legend') }}</legend>
    <div class="ref-row">
      <div class="field">
        <label for="{{ $id('book') }}" data-id="q#-book">{{ __('studio.scripture.book') }}</label>
        <select class="inp" id="{{ $id('book') }}" data-id="q#-book" name="{{ $nm('book') }}" data-name="questions[#][book]">
          <option value="">{{ __('studio.scripture.choose_book') }}</option>
          @foreach ($books as $book => $chapters)
            <option value="{{ $book }}" data-chapters="{{ $chapters }}" @selected(($parts['book'] ?? null) === $book)>{{ $book }}</option>
          @endforeach
        </select>
      </div>
      <div class="field num">
        <label for="{{ $id('chapter') }}" data-id="q#-chapter">{{ __('studio.scripture.chapter') }}</label>
        <input class="inp" id="{{ $id('chapter') }}" data-id="q#-chapter" name="{{ $nm('chapter') }}" data-name="questions[#][chapter]" type="number" inputmode="numeric" min="1" max="150" value="{{ $parts['chapter'] ?? '' }}"/>
      </div>
      <div class="field num">
        <label for="{{ $id('verse') }}" data-id="q#-verse">{{ __('studio.scripture.verse') }}</label>
        <input class="inp" id="{{ $id('verse') }}" data-id="q#-verse" name="{{ $nm('verse') }}" data-name="questions[#][verse]" type="number" inputmode="numeric" min="1" max="176" value="{{ $parts['verse'] ?? '' }}"/>
      </div>
      <div class="field num">
        <label for="{{ $id('to') }}" data-id="q#-to">{{ __('studio.scripture.to') }}</label>
        <input class="inp" id="{{ $id('to') }}" data-id="q#-to" name="{{ $nm('to') }}" data-name="questions[#][to]" type="number" inputmode="numeric" min="1" max="176" value="{{ $parts['to'] ?? '' }}"/>
      </div>
    </div>
  </fieldset>

  <fieldset class="ref" data-ref="message" @if ($shelf !== 'message') hidden @endif>
    <legend>{{ __('studio.sermon.legend') }}</legend>
    <div class="field finder-sermon" hidden data-js>
      <label for="{{ $id('find') }}" data-id="q#-find">{{ __('studio.sermon.find') }}</label>
      <input class="inp" id="{{ $id('find') }}" data-id="q#-find" type="search" data-act="find" placeholder="{{ __('studio.sermon.find_placeholder') }}" autocomplete="off"/>
      <ul class="picks" data-picks></ul>
    </div>
    <div class="ref-row">
      <div class="field">
        <label for="{{ $id('sermon') }}" data-id="q#-sermon">{{ __('studio.sermon.code') }}</label>
        <input class="inp" id="{{ $id('sermon') }}" data-id="q#-sermon" name="{{ $nm('sermon') }}" data-name="questions[#][sermon]" maxlength="16" autocomplete="off" value="{{ $q['sermon'] ?? '' }}" data-f="sermon"/>
      </div>
      <div class="field num">
        <label for="{{ $id('paragraph') }}" data-id="q#-paragraph">{{ __('studio.sermon.paragraph') }}</label>
        <input class="inp" id="{{ $id('paragraph') }}" data-id="q#-paragraph" name="{{ $nm('paragraph') }}" data-name="questions[#][paragraph]" type="number" inputmode="numeric" min="1" value="{{ $q['paragraph'] ?? '' }}" data-f="paragraph"/>
      </div>
    </div>
    <p class="muted chosen" data-chosen aria-live="polite"></p>
    <input type="hidden" name="{{ $nm('quote') }}" data-name="questions[#][quote]" value="{{ $q['quote'] ?? '' }}" data-f="quote"/>
    <figure class="quote" data-quote-box @if (empty($q['quote'])) hidden @endif>
      <blockquote data-quote-text>{{ $q['quote'] ?? '' }}</blockquote>
      <button type="button" class="btn sm plain" data-act="unquote" hidden data-js>{{ __('studio.sermon.remove_quote') }}</button>
    </figure>
    @if ($textInstalled)
      <div class="text-tools" hidden data-js>
        <button type="button" class="btn sm plain" data-act="show-para">{{ __('studio.sermon.show') }}</button>
        <div class="para" data-para hidden>
          <p class="para-text" data-para-text></p>
          <div class="ref-row">
            <div class="field num"><label for="{{ $id('from') }}" data-id="q#-from">{{ __('studio.sermon.from_word') }}</label><input class="inp" id="{{ $id('from') }}" data-id="q#-from" type="number" min="1" data-f="from"/></div>
            <div class="field num"><label for="{{ $id('upto') }}" data-id="q#-upto">{{ __('studio.sermon.to_word') }}</label><input class="inp" id="{{ $id('upto') }}" data-id="q#-upto" type="number" min="1" data-f="upto"/></div>
          </div>
          <div class="bar-acts">
            <button type="button" class="btn sm" data-act="quote-all">{{ __('studio.sermon.quote_all') }}</button>
            <button type="button" class="btn sm plain" data-act="quote-words">{{ __('studio.sermon.quote_words') }}</button>
            <button type="button" class="btn sm plain" data-act="quote-selected">{{ __('studio.sermon.quote_selected') }}</button>
          </div>
        </div>
        <div class="field">
          <label for="{{ $id('search') }}" data-id="q#-search">{{ __('studio.sermon.search_text') }}</label>
          <div class="bar-acts"><input class="inp" id="{{ $id('search') }}" data-id="q#-search" type="search" data-f="search" placeholder="{{ __('studio.sermon.search_text_placeholder') }}" autocomplete="off"/><button type="button" class="btn sm plain" data-act="search">{{ __('studio.sermon.search_go') }}</button></div>
          <ul class="picks" data-hits></ul>
        </div>
      </div>
    @else
      <p class="muted fine">{{ __('studio.sermon.text_missing') }}</p>
    @endif
  </fieldset>
</fieldset>
