@php
    $health = app(\App\Support\Health::class);
    $tz = app(\App\Support\Settings::class)->timezone();
    $backup = $health->lastBackup();
    $backupOld = $backup && $backup['at']->lt(now()->subDays(2));
    $disk = $health->disk();
    $diskLow = $disk && $disk['free'] < 1024 ** 3;
    $db = $health->database();
    $live = $health->liveServer();
    $socket = $health->socket();
    $fs = fn ($b) => \Illuminate\Support\Number::fileSize((int) $b, 1);
    $mark = fn (bool $ok) => $ok ? __('health.ok') : __('health.warning');
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <dl class="ff-health" style="display:grid;gap:1.25rem">
            <div>
                <dt style="font-weight:700">{{ __('health.version') }}</dt>
                <dd data-health="version">{{ __('health.version_text', ['version' => $health->version()]) }}</dd>
                <dd style="opacity:.85">{{ __('health.version_help') }}</dd>
            </div>
            <div>
                <dt style="font-weight:700">{{ __('health.backup') }}
                    <x-filament::badge :color="$backup && ! $backupOld ? 'success' : 'warning'" style="display:inline-flex;margin-inline-start:.5rem">{{ $mark($backup && ! $backupOld) }}</x-filament::badge>
                </dt>
                <dd data-health="backup">
                    @if ($backup)
                        {{ __('health.backup_at', ['when' => $backup['at']->copy()->timezone($tz)->isoFormat('LLL'), 'ago' => $backup['at']->diffForHumans(), 'size' => $fs($backup['size'])]) }}
                    @else
                        {{ __('health.backup_none') }}
                    @endif
                </dd>
                @if ($backupOld)<dd>{{ __('health.backup_old') }}</dd>@endif
            </div>
            <div>
                <dt style="font-weight:700">{{ __('health.disk') }}
                    <x-filament::badge :color="$disk && ! $diskLow ? 'success' : 'warning'" style="display:inline-flex;margin-inline-start:.5rem">{{ $mark($disk && ! $diskLow) }}</x-filament::badge>
                </dt>
                <dd data-health="disk">{{ $disk ? __('health.disk_text', ['free' => $fs($disk['free']), 'total' => $fs($disk['total'])]) : __('health.disk_unknown') }}</dd>
                @if ($diskLow)<dd>{{ __('health.disk_low') }}</dd>@endif
            </div>
            <div>
                <dt style="font-weight:700">{{ __('health.database') }}</dt>
                <dd data-health="database">{{ $db['size'] !== null ? __('health.database_text', ['driver' => $db['driver'], 'size' => $fs($db['size'])]) : __('health.database_text_nosize', ['driver' => $db['driver']]) }}</dd>
            </div>
            <div>
                <dt style="font-weight:700">{{ __('health.live') }}
                    <x-filament::badge :color="$live === 'down' ? 'warning' : 'success'" style="display:inline-flex;margin-inline-start:.5rem">{{ $mark($live !== 'down') }}</x-filament::badge>
                </dt>
                <dd><strong>{{ __('health.live_server') }}:</strong> <span data-health="live-server" data-state="{{ $live }}">{{ match ($live) { 'ok' => __('health.live_server_ok'), 'off' => __('health.live_server_off'), default => __('health.live_server_down') } }}</span></dd>
                @if ($socket)
                    <dd><strong>{{ __('health.live_browser') }}:</strong>
                        <span id="ff-health-socket" role="status" data-health="live-browser" data-state="checking"
                              data-url="{{ $socket['url'] }}" data-key="{{ $socket['key'] }}"
                              data-ok="{{ __('health.live_browser_ok') }}" data-down="{{ __('health.live_browser_down') }}">{{ __('health.live_browser_checking') }}</span>
                        <noscript>{{ __('health.live_browser_noscript') }}</noscript>
                    </dd>
                @endif
            </div>
        </dl>
    </x-filament::section>
    @if ($socket)
        <script src="{{ \App\Support\Asset::url('app/health.js') }}" defer></script>
    @endif
</x-filament-panels::page>
