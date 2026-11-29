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

  @include('studio.sermon-ref', ['nm' => $nm, 'id' => $id, 'dn' => fn (string $f) => "questions[#][$f]", 'di' => fn (string $f) => "q#-$f",
      'ref' => $q, 'attrs' => 'data-ref="message"', 'hide' => $shelf !== 'message', 'legend' => __('studio.sermon.legend')])
</fieldset>
