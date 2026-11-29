{{-- The language picker (Milestone 12): shown only when more than one language is installed. Works without the page script. --}}
@php $languages = app(\App\Support\Languages::class); @endphp
@if ($languages->hasChoice())
  <form class="lang-pick" method="get" action="/{{ ltrim(request()->path(), '/') === '' ? '' : ltrim(request()->path(), '/') }}">
    <label for="lang-pick">{{ __('common.language_label') }}</label>
    <select id="lang-pick" name="lang">
      @foreach ($languages->installed() as $code => $name)
        <option value="{{ $code }}" lang="{{ $code }}" @selected($code === app()->getLocale())>{{ $name }}</option>
      @endforeach
    </select>
    <button class="btn plain sm" type="submit">{{ __('common.language_go') }}</button>
  </form>
@endif
