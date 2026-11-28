{{-- Shared head: one stylesheet, and data saver applied before the first paint. --}}
<link rel="stylesheet" href="{{ \App\Support\Asset::url('app/app.css') }}"/>
<link rel="preload" href="/app/fonts/nunito-800.woff2" as="font" type="font/woff2" crossorigin/>
<script>(function(){var r=document.documentElement,v=null;try{v=localStorage.getItem('ff.lite')}catch(e){}if(v==='1'||(v===null&&r.dataset.liteDefault==='1'))r.classList.add('lite')})()</script>
