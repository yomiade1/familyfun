{{--
  A sermon reference with the sermon picker: catalogue search, sermon code,
  paragraph, the exact quote, and (with the library text installed) the
  paragraph and text search. Used by quiz questions and by Message articles'
  quotes. $nm and $id give the field names and ids; $dn and $di the
  templates the page script renumbers.
--}}
  <fieldset class="ref" {!! $attrs !!} @if ($hide) hidden @endif>
    <legend>{{ $legend }}</legend>
    <div class="field finder-sermon" hidden data-js>
      <label for="{{ $id('find') }}" data-id="{{ $di('find') }}">{{ __('studio.sermon.find') }}</label>
      <input class="inp" id="{{ $id('find') }}" data-id="{{ $di('find') }}" type="search" data-act="find" placeholder="{{ __('studio.sermon.find_placeholder') }}" autocomplete="off"/>
      <ul class="picks" data-picks></ul>
    </div>
    <div class="ref-row">
      <div class="field">
        <label for="{{ $id('sermon') }}" data-id="{{ $di('sermon') }}">{{ __('studio.sermon.code') }}</label>
        <input class="inp" id="{{ $id('sermon') }}" data-id="{{ $di('sermon') }}" name="{{ $nm('sermon') }}" data-name="{{ $dn('sermon') }}" maxlength="16" autocomplete="off" value="{{ $ref['sermon'] ?? '' }}" data-f="sermon"/>
      </div>
      <div class="field num">
        <label for="{{ $id('paragraph') }}" data-id="{{ $di('paragraph') }}">{{ __('studio.sermon.paragraph') }}</label>
        <input class="inp" id="{{ $id('paragraph') }}" data-id="{{ $di('paragraph') }}" name="{{ $nm('paragraph') }}" data-name="{{ $dn('paragraph') }}" type="number" inputmode="numeric" min="1" value="{{ $ref['paragraph'] ?? '' }}" data-f="paragraph"/>
      </div>
    </div>
    <p class="muted chosen" data-chosen aria-live="polite"></p>
    <input type="hidden" name="{{ $nm('quote') }}" data-name="{{ $dn('quote') }}" value="{{ $ref['quote'] ?? '' }}" data-f="quote"/>
    <figure class="quote" data-quote-box @if (empty($ref['quote'])) hidden @endif>
      <blockquote data-quote-text>{{ $ref['quote'] ?? '' }}</blockquote>
      <button type="button" class="btn sm plain" data-act="unquote" hidden data-js>{{ __('studio.sermon.remove_quote') }}</button>
    </figure>
    @if ($textInstalled)
      <div class="text-tools" hidden data-js>
        <button type="button" class="btn sm plain" data-act="show-para">{{ __('studio.sermon.show') }}</button>
        <div class="para" data-para hidden>
          <p class="para-text" data-para-text></p>
          <div class="ref-row">
            <div class="field num"><label for="{{ $id('from') }}" data-id="{{ $di('from') }}">{{ __('studio.sermon.from_word') }}</label><input class="inp" id="{{ $id('from') }}" data-id="{{ $di('from') }}" type="number" min="1" data-f="from"/></div>
            <div class="field num"><label for="{{ $id('upto') }}" data-id="{{ $di('upto') }}">{{ __('studio.sermon.to_word') }}</label><input class="inp" id="{{ $id('upto') }}" data-id="{{ $di('upto') }}" type="number" min="1" data-f="upto"/></div>
          </div>
          <div class="bar-acts">
            <button type="button" class="btn sm" data-act="quote-all">{{ __('studio.sermon.quote_all') }}</button>
            <button type="button" class="btn sm plain" data-act="quote-words">{{ __('studio.sermon.quote_words') }}</button>
            <button type="button" class="btn sm plain" data-act="quote-selected">{{ __('studio.sermon.quote_selected') }}</button>
          </div>
        </div>
        <div class="field">
          <label for="{{ $id('search') }}" data-id="{{ $di('search') }}">{{ __('studio.sermon.search_text') }}</label>
          <div class="bar-acts"><input class="inp" id="{{ $id('search') }}" data-id="{{ $di('search') }}" type="search" data-f="search" placeholder="{{ __('studio.sermon.search_text_placeholder') }}" autocomplete="off"/><button type="button" class="btn sm plain" data-act="search">{{ __('studio.sermon.search_go') }}</button></div>
          <ul class="picks" data-hits></ul>
        </div>
      </div>
    @else
      <p class="muted fine">{{ __('studio.sermon.text_missing') }}</p>
    @endif
  </fieldset>
