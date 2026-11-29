{{-- Every page's footer links to the credits. Signed out, the credits are on the landing page. --}}
<footer class="page-foot"><a href="{{ auth()->check() ? '/credits' : '/#credits' }}">{{ __('credits.link') }}</a>@include('partials.language')</footer>
