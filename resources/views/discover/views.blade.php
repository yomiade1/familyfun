{{-- Discover's three ways in: browse, the timeline and the atlas. --}}
<nav class="seasons chips-row dv-views" aria-label="{{ __('discover.views_label') }}">
  @foreach (['browse' => '/discover', 'timeline' => '/discover/timeline', 'atlas' => '/discover/atlas'] as $key => $href)
    <a class="chip" href="{{ $href }}" @if ($view === $key) aria-current="page" @endif>{{ __("discover.views.$key") }}</a>
  @endforeach
</nav>
