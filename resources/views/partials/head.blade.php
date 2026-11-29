{{-- Shared head: data saver applied before the first paint, then one stylesheet. The heading font is fetched early, except under data saver (Milestone 12), where the stylesheet goes first. --}}
@include('partials.lite-script')
<link rel="stylesheet" href="{{ \App\Support\Asset::url('app/app.css') }}"/>
<script>if(!document.documentElement.classList.contains('lite')){var f=document.createElement('link');f.rel='preload';f.as='font';f.type='font/woff2';f.crossOrigin='anonymous';f.href='/app/fonts/nunito-800.woff2';document.head.appendChild(f)}</script>
