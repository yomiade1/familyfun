@php
    $store = app(\App\Support\Backups::class);
    $latest = $store->latest();
    $rows = $this->backups();
    $tz = app(\App\Support\Settings::class)->timezone();
@endphp
<x-filament-panels::page>
    <x-filament::section :heading="__('backups.about')">
        <div style="display:grid;gap:.75rem">
            <p>
                @if ($latest)
                    {{ __('backups.last', ['when' => $latest['at']->copy()->timezone($tz)->isoFormat('LLL'), 'size' => \Illuminate\Support\Number::fileSize($latest['size'], 1)]) }}
                @else
                    {{ __('backups.none') }}
                @endif
            </p>
            <p>{{ __('backups.about_help') }}</p>
            <p>{{ __('backups.nightly', ['time' => config('install.backups.nightly_at'), 'days' => config('install.backups.keep_days')]) }}</p>
        </div>
    </x-filament::section>

    <x-filament::section :heading="__('backups.kept')" :description="__('backups.kept_help')">
        @if ($rows === [])
            <p>{{ __('backups.none') }}</p>
        @else
            <ul class="ff-backups" style="display:grid;gap:0;margin:0;padding:0;list-style:none">
                @foreach ($rows as $row)
                    <li style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.5rem 1rem;padding:.75rem 0;border-top:1px solid rgba(127,127,127,.25)">
                        <div style="min-width:0">
                            <p style="font-weight:600">{{ $row['when'] }}</p>
                            <p style="opacity:.85">{{ $row['why'] }} · {{ $row['size'] }}</p>
                        </div>
                        <x-filament::button tag="a" size="sm" color="gray" icon="heroicon-o-arrow-down-tray" :href="$row['url']">
                            {{ __('backups.download') }}<span style="position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0 0 0 0);white-space:nowrap"> {{ $row['when'] }}</span>
                        </x-filament::button>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    <x-filament::section :heading="__('backups.restore')">
        <div style="display:grid;gap:.75rem">
            <p>{{ __('backups.restore_help') }}</p>
            <pre style="white-space:pre-wrap;word-break:break-all;padding:.75rem;border-radius:.5rem;background:rgba(127,127,127,.12)"><code>{{ __('backups.restore_command', ['file' => $rows[0]['name'] ?? __('backups.restore_example')]) }}</code></pre>
            <p>{{ __('backups.restore_after') }}</p>
        </div>
    </x-filament::section>
</x-filament-panels::page>
