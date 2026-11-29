{{--
  A sermon chosen from the catalogue by the Studio's sermon picker (search
  by title, year or code), with no paragraph or quote: for the games' items
  that use catalogue facts only (Milestone 11). $name is the field's name,
  $fid its id, $value the code and $label what it is called.
--}}
<div class="ref" data-q>
  <div class="field finder-sermon" hidden data-js>
    <label for="{{ $fid }}-find">{{ __('studio.sermon.find') }}</label>
    <input class="inp" id="{{ $fid }}-find" type="search" data-act="find" placeholder="{{ __('studio.sermon.find_placeholder') }}" autocomplete="off"/>
    <ul class="picks" data-picks></ul>
  </div>
  <div class="field">
    <label for="{{ $fid }}">{{ $label }}</label>
    <input class="inp" id="{{ $fid }}" name="{{ $name }}" maxlength="16" autocomplete="off" value="{{ $value }}" data-f="sermon" @if ($error ?? false) aria-invalid="true" @endif/>
  </div>
  <p class="muted chosen" data-chosen aria-live="polite">{{ $sermon?->label() }}</p>
  <input type="hidden" data-f="quote" value=""/>
  <figure class="quote" data-quote-box hidden><blockquote data-quote-text></blockquote></figure>
</div>
