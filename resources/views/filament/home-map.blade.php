{{-- A flat world map from the globe's coastlines. Tapping it sets the home's latitude and longitude; the dot shows them. --}}
@php
    $base = \Illuminate\Support\Str::beforeLast($getStatePath(), '.');
@endphp
<div
    x-data="{
        lat: $wire.$entangle('{{ $base }}.latitude', true),
        lon: $wire.$entangle('{{ $base }}.longitude', true),
        get ok() { return this.lat !== null && this.lat !== '' && this.lon !== null && this.lon !== '' && ! isNaN(+this.lat) && ! isNaN(+this.lon) },
        put(e) {
            const r = this.$refs.map.getBoundingClientRect();
            this.lon = Math.round(((e.clientX - r.left) / r.width * 360 - 180) * 100) / 100;
            this.lat = Math.round((90 - (e.clientY - r.top) / r.height * 180) * 100) / 100;
        },
    }"
    class="ff-map"
>
    <svg x-ref="map" x-on:click="put($event)" viewBox="0 0 360 180" role="img" aria-label="{{ __('homes.map_label') }}" style="width:100%;height:auto;display:block;border-radius:.75rem;background:#1d2f7a;cursor:crosshair;touch-action:manipulation">
        <path d="{{ $land }}" fill="#f4c95d" stroke="#e0b44a" stroke-width=".4" stroke-linejoin="round"/>
        <g x-show="ok" x-bind:transform="'translate(' + (+lon + 180) + ' ' + (90 - +lat) + ')'">
            <circle r="4.5" fill="#ff6b4a" stroke="#fff" stroke-width="1.5"/>
        </g>
    </svg>
</div>
