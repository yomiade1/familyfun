<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/** What the steward's Health page shows (Milestone 13). */
class Health
{
    public function __construct(private Backups $backups) {}

    public function version(): string
    {
        return (string) config('install.version');
    }

    /** @return array{name: string, path: string, size: int, at: \Illuminate\Support\Carbon, reason: string}|null */
    public function lastBackup(): ?array
    {
        return $this->backups->latest();
    }

    /** @return array{free: float, total: float}|null bytes on the data volume */
    public function disk(): ?array
    {
        $path = $this->backups->folder();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        return $free === false || $total === false ? null : ['free' => $free, 'total' => $total];
    }

    /** @return array{driver: string, size: int|null} */
    public function database(): array
    {
        $driver = DB::getDriverName();
        $size = null;
        try {
            if ($driver === 'sqlite') {
                $file = DB::connection()->getDatabaseName();
                $size = is_file($file) ? (int) filesize($file) : null;
            } elseif ($driver === 'pgsql') {
                $size = (int) DB::selectOne('SELECT pg_database_size(current_database()) AS s')->s;
            }
        } catch (Throwable) {
            $size = null;
        }

        return ['driver' => $driver === 'pgsql' ? 'PostgreSQL' : ($driver === 'sqlite' ? 'SQLite' : $driver), 'size' => $size];
    }

    /** "off" (polling only), "ok" or "down": whether the app can reach Reverb. */
    public function liveServer(): string
    {
        if (config('broadcasting.default') !== 'reverb') {
            return 'off';
        }
        $options = (array) config('broadcasting.connections.reverb.options');
        $url = ($options['scheme'] ?? 'http').'://'.($options['host'] ?? '127.0.0.1').':'.($options['port'] ?? 8080).'/up';
        try {
            return Http::timeout(2)->connectTimeout(2)->get($url)->successful() ? 'ok' : 'down';
        } catch (Throwable) {
            return 'down';
        }
    }

    /** What the page script needs to try the socket from the browser, as family pages do. */
    public function socket(): ?array
    {
        if (config('broadcasting.default') !== 'reverb') {
            return null;
        }

        return ['url' => config('live.socket_url') ?: null, 'key' => config('broadcasting.connections.reverb.key')];
    }
}
