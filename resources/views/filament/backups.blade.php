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
            <div style="overflow-x:auto">
                <table class="ff-backups" style="width:100%;border-collapse:collapse;text-align:start">
                    <thead>
                        <tr>
                            <th scope="col" style="text-align:start;padding:.5rem">{{ __('backups.columns.when') }}</th>
                            <th scope="col" style="text-align:start;padding:.5rem">{{ __('backups.columns.why') }}</th>
                            <th scope="col" style="text-align:start;padding:.5rem">{{ __('backups.columns.size') }}</th>
                            <th scope="col" style="text-align:start;padding:.5rem">{{ __('backups.columns.file') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr style="border-top:1px solid rgba(127,127,127,.25)">
                                <td style="padding:.5rem">{{ $row['when'] }}</td>
                                <td style="padding:.5rem">{{ $row['why'] }}</td>
                                <td style="padding:.5rem">{{ $row['size'] }}</td>
                                <td style="padding:.5rem">
                                    <x-filament::button tag="a" size="sm" color="gray" icon="heroicon-o-arrow-down-tray" :href="$row['url']">
                                        {{ __('backups.download') }}<span class="sr-only"> {{ $row['when'] }}</span>
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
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
