<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Backups (Milestone 13): one zip archive holding the database and the
 * uploads.
 *
 *   manifest.json            what it is: version, when, which migrations had run, row counts
 *   database/{table}.jsonl   every row of every table, one JSON object a line
 *   files/private/...        uploads (storage/app/private), less what is only passing through
 *   files/public/...         storage/app/public
 *
 * The rows are written the same way on SQLite and PostgreSQL, so a backup
 * restores on either. Restoring empties the database, builds the tables as
 * they were when the backup was made (the migrations it lists), puts every
 * row back, puts the uploads back, then runs any newer migrations: a backup
 * from an older release comes back upgraded.
 */
class Backups
{
    public const FORMAT = 1;

    /** Names this class gives archives; nothing else in the folder is listed. */
    public const NAME = '/^familyfun-\d{8}-\d{6}-[a-z-]{2,20}(-\d{1,3})?\.zip$/';

    public const REASONS = ['manual', 'nightly', 'before-update', 'before-restore', 'uploaded'];

    public function folder(): string
    {
        $path = (string) config('install.backups.path');
        File::ensureDirectoryExists($path, 0750);

        return $path;
    }

    /**
     * Makes a backup now and returns its path.
     */
    public function create(string $reason = 'manual'): string
    {
        if (! in_array($reason, self::REASONS, true)) {
            throw new RuntimeException("Unknown backup reason [$reason].");
        }
        $stamp = 'familyfun-'.now('UTC')->format('Ymd-His').'-'.$reason;
        $path = $this->folder().DIRECTORY_SEPARATOR.$stamp.'.zip';
        for ($n = 2; is_file($path); $n++) {
            $path = $this->folder().DIRECTORY_SEPARATOR.$stamp.'-'.$n.'.zip';
        }

        $work = $this->workFolder();
        try {
            $counts = [];
            $migrations = Schema::hasTable('migrations')
                ? DB::table('migrations')->orderBy('id')->pluck('migration')->all()
                : [];
            File::ensureDirectoryExists($work.'/database');
            // One consistent picture of the database, even while the family plays.
            DB::transaction(function () use ($work, &$counts) {
                foreach ($this->tables() as $table) {
                    $counts[$table] = $this->dumpTable($table, $work.'/database/'.$table.'.jsonl');
                }
            });

            $manifest = [
                'app' => 'familyfun',
                'format' => self::FORMAT,
                'version' => config('install.version'),
                'created_at' => now('UTC')->toIso8601String(),
                'reason' => $reason,
                'driver' => DB::getDriverName(),
                'migrations' => $migrations,
                'tables' => $counts,
                'sermon_text' => Schema::hasTable('sermon_paragraphs') && DB::table('sermon_paragraphs')->exists(),
            ];

            $partial = $path.'.part';
            $zip = new ZipArchive;
            if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException("Cannot write $partial.");
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            foreach (File::files($work.'/database') as $file) {
                $zip->addFile($file->getPathname(), 'database/'.$file->getFilename());
            }
            foreach ($this->uploads() as $relative => $absolute) {
                $zip->addFile($absolute, 'files/'.$relative);
                // Pictures are already compressed.
                if (preg_match('/\.(jpe?g|png|webp|gif|zip|gz)$/i', $relative)) {
                    $zip->setCompressionName('files/'.$relative, ZipArchive::CM_STORE);
                }
            }
            if (! $zip->close()) {
                throw new RuntimeException("Cannot write $partial.");
            }
            rename($partial, $path);
            @chmod($path, 0640);
        } finally {
            File::deleteDirectory($work);
        }

        return $path;
    }

    /**
     * Every backup in the folder, newest first.
     *
     * @return list<array{name: string, path: string, size: int, at: Carbon, reason: string}>
     */
    public function list(): array
    {
        $out = [];
        foreach (File::files($this->folder()) as $file) {
            if (! preg_match(self::NAME, $file->getFilename())) {
                continue;
            }
            preg_match('/^familyfun-(\d{8}-\d{6})-([a-z-]+?)(?:-\d+)?\.zip$/', $file->getFilename(), $m);
            $out[] = [
                'name' => $file->getFilename(),
                'path' => $file->getPathname(),
                'size' => $file->getSize(),
                'at' => Carbon::createFromFormat('Ymd-His', $m[1], 'UTC'),
                'reason' => in_array($m[2], self::REASONS, true) ? $m[2] : 'manual',
            ];
        }
        usort($out, fn ($a, $b) => [$b['at'], $b['name']] <=> [$a['at'], $a['name']]);

        return $out;
    }

    /** @return array{name: string, path: string, size: int, at: Carbon, reason: string}|null */
    public function latest(): ?array
    {
        return $this->list()[0] ?? null;
    }

    /** The path of a backup by its name, or null when there is none. */
    public function find(string $name): ?string
    {
        if (! preg_match(self::NAME, $name)) {
            return null;
        }
        $path = $this->folder().DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    /**
     * Removes backups older than the days kept, always keeping the newest.
     * Returns how many were removed.
     */
    public function prune(): int
    {
        $cutoff = now('UTC')->subDays((int) config('install.backups.keep_days'));
        $removed = 0;
        foreach (array_slice($this->list(), 1) as $backup) {
            if ($backup['at']->lt($cutoff)) {
                File::delete($backup['path']);
                $removed++;
            }
        }

        return $removed;
    }

    /**
     * Reads and checks a backup's manifest without restoring it.
     *
     * @return array<string, mixed>
     */
    public function manifest(string $path): array
    {
        $zip = new ZipArchive;
        if (! is_file($path) || $zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('backups.errors.unreadable'));
        }
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true);
        $zip->close();
        if (! is_array($manifest) || ($manifest['app'] ?? null) !== 'familyfun' || ! is_array($manifest['migrations'] ?? null) || ! is_array($manifest['tables'] ?? null)) {
            throw new RuntimeException(__('backups.errors.not_backup'));
        }
        if (($manifest['format'] ?? 0) > self::FORMAT) {
            throw new RuntimeException(__('backups.errors.newer', ['version' => $manifest['version'] ?? '?']));
        }

        return $manifest;
    }

    /**
     * Migrations the database (or a backup) has run that this code does not
     * have: it was made by a newer release.
     *
     * @param  list<string>  $ran
     * @return list<string>
     */
    public function unknownMigrations(array $ran): array
    {
        $known = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), File::glob(database_path('migrations/*.php')));

        return array_values(array_diff($ran, $known));
    }

    /**
     * Replaces everything in this install with the backup at $path, then
     * brings it up to this release. Returns the manifest.
     *
     * @return array<string, mixed>
     */
    public function restore(string $path): array
    {
        $manifest = $this->manifest($path);
        if ($unknown = $this->unknownMigrations($manifest['migrations'])) {
            throw new RuntimeException(__('backups.errors.newer', ['version' => $manifest['version'] ?? '?']).' ('.implode(', ', $unknown).')');
        }

        $work = $this->workFolder();
        try {
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                throw new RuntimeException(__('backups.errors.unreadable'));
            }
            // Only the names this class writes are taken out.
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = (string) $zip->getNameIndex($i);
                if (str_contains($entry, '..') || str_starts_with($entry, '/') || str_contains($entry, '\\')) {
                    throw new RuntimeException(__('backups.errors.not_backup'));
                }
                if (preg_match('#^(database/[a-z0-9_]+\.jsonl|files/(private|public)/.+)$#', $entry) && ! str_ends_with($entry, '/')) {
                    $names[] = $entry;
                }
            }
            if (! $zip->extractTo($work, $names)) {
                throw new RuntimeException(__('backups.errors.unreadable'));
            }
            $zip->close();

            // 1. Empty the database and build the tables the backup had.
            $this->dropEverything();
            Artisan::call('migrate:install');
            $files = array_map(fn ($m) => database_path("migrations/$m.php"), $manifest['migrations']);
            if ($files) {
                Artisan::call('migrate', ['--path' => $files, '--realpath' => true, '--force' => true]);
            }

            // 2. Every row back, parents before children.
            $this->withoutForeignKeys(function () use ($manifest, $work) {
                foreach ($this->insertOrder(array_keys($manifest['tables'])) as $table) {
                    $file = $work.'/database/'.$table.'.jsonl';
                    if (is_file($file) && Schema::hasTable($table)) {
                        $this->loadTable($table, $file);
                    }
                }
            });
            $this->resetSequences();

            // 3. The uploads back.
            foreach (['private', 'public'] as $disk) {
                $target = storage_path("app/$disk");
                File::ensureDirectoryExists($target);
                foreach (File::directories($target) as $dir) {
                    if (! in_array(basename($dir), (array) config('install.backups.skip_private'), true) && realpath($dir) !== realpath($this->folder())) {
                        File::deleteDirectory($dir);
                    }
                }
                foreach (File::files($target) as $file) {
                    if ($file->getFilename() !== '.gitignore') {
                        File::delete($file->getPathname());
                    }
                }
                if (is_dir("$work/files/$disk")) {
                    File::copyDirectory("$work/files/$disk", $target);
                }
            }

            // 4. Up to this release.
            Artisan::call('migrate', ['--force' => true]);
            Cache::flush();
            app()->forgetInstance(Settings::class);
        } finally {
            File::deleteDirectory($work);
        }

        return $manifest;
    }

    /** @return list<string> the tables a backup holds */
    public function tables(): array
    {
        $skip = (array) config('install.backups.skip_tables');
        $tables = [];
        foreach (Schema::getTables() as $table) {
            $name = $table['name'];
            if (($table['schema'] ?? null) !== null && DB::getDriverName() === 'pgsql' && $table['schema'] !== $this->pgSchema()) {
                continue;
            }
            if (in_array($name, $skip, true) || str_starts_with($name, 'sqlite_') || str_contains($name, '_fts')) {
                continue;
            }
            $tables[] = $name;
        }
        sort($tables);

        return $tables;
    }

    private function dumpTable(string $table, string $file): int
    {
        $columns = Schema::getColumnListing($table);
        $order = in_array('id', $columns, true) ? ['id'] : $columns;
        $out = fopen($file, 'w');
        $count = 0;
        $query = DB::table($table);
        foreach ($order as $column) {
            $query->orderBy($column);
        }
        foreach ($query->lazy(500) as $row) {
            fwrite($out, json_encode((array) $row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
            $count++;
        }
        fclose($out);

        return $count;
    }

    private function loadTable(string $table, string $file): void
    {
        $columns = [];
        foreach (Schema::getColumns($table) as $column) {
            $columns[$column['name']] = strtolower((string) ($column['type_name'] ?? ''));
        }
        $batch = [];
        $size = max(1, intdiv(900, max(1, count($columns))));
        $in = fopen($file, 'r');
        while (($line = fgets($in)) !== false) {
            $row = json_decode($line, true);
            if (! is_array($row)) {
                continue;
            }
            $row = array_intersect_key($row, $columns);
            foreach ($row as $name => $value) {
                if ($value !== null && in_array($columns[$name], ['bool', 'boolean'], true)) {
                    $row[$name] = (bool) $value;
                }
            }
            $batch[] = $row;
            if (count($batch) >= $size) {
                DB::table($table)->insert($batch);
                $batch = [];
            }
        }
        fclose($in);
        if ($batch) {
            DB::table($table)->insert($batch);
        }
    }

    /**
     * Tables in an order where each comes after the tables it points at.
     *
     * @param  list<string>  $tables
     * @return list<string>
     */
    private function insertOrder(array $tables): array
    {
        $needs = [];
        foreach ($tables as $table) {
            $needs[$table] = Schema::hasTable($table)
                ? array_values(array_filter(array_unique(array_column(Schema::getForeignKeys($table), 'foreign_table')), fn ($t) => $t !== $table && in_array($t, $tables, true)))
                : [];
        }
        $order = [];
        $visit = function (string $table, array $path = []) use (&$visit, &$order, $needs) {
            if (in_array($table, $order, true) || in_array($table, $path, true)) {
                return;
            }
            foreach ($needs[$table] ?? [] as $parent) {
                $visit($parent, [...$path, $table]);
            }
            $order[] = $table;
        };
        foreach ($tables as $table) {
            $visit($table);
        }

        return $order;
    }

    /** Drops every table, one by one, so other connections to the file stay sound. */
    private function dropEverything(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::dropAllTables();

            return;
        }
        DB::statement('PRAGMA foreign_keys = OFF');
        $rows = DB::select("SELECT name, sql FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'");
        $virtual = array_filter($rows, fn ($r) => str_starts_with(strtoupper((string) $r->sql), 'CREATE VIRTUAL TABLE'));
        foreach ($virtual as $row) {
            DB::statement('DROP TABLE IF EXISTS "'.$row->name.'"');
        }
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'") as $row) {
            DB::statement('DROP TABLE IF EXISTS "'.$row->name.'"');
        }
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'view'") as $row) {
            DB::statement('DROP VIEW IF EXISTS "'.$row->name.'"');
        }
        DB::statement('PRAGMA foreign_keys = ON');
    }

    private function withoutForeignKeys(callable $callback): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
            try {
                DB::transaction(fn () => $callback());
            } finally {
                DB::statement('PRAGMA foreign_keys = ON');
            }

            return;
        }
        DB::transaction(fn () => $callback());
    }

    /** PostgreSQL: new rows continue after the restored ids. */
    private function resetSequences(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach ($this->tables() as $table) {
            if (Schema::hasColumn($table, 'id') && DB::selectOne('SELECT pg_get_serial_sequence(?, ?) AS s', [$table, 'id'])?->s) {
                DB::statement("SELECT setval(pg_get_serial_sequence('\"$table\"', 'id'), COALESCE((SELECT MAX(id) FROM \"$table\"), 1), (SELECT MAX(id) FROM \"$table\") IS NOT NULL)");
            }
        }
    }

    private function pgSchema(): string
    {
        $schema = config('database.connections.'.DB::getDefaultConnection().'.search_path') ?? 'public';

        return is_array($schema) ? ($schema[0] ?? 'public') : (explode(',', (string) $schema)[0] ?: 'public');
    }

    /**
     * The uploads to keep, by their name in the archive.
     *
     * @return array<string, string>
     */
    private function uploads(): array
    {
        $out = [];
        $backups = realpath($this->folder()) ?: '';
        foreach (['private', 'public'] as $disk) {
            $root = storage_path("app/$disk");
            if (! is_dir($root)) {
                continue;
            }
            foreach (File::allFiles($root) as $file) {
                $relative = str_replace('\\', '/', $file->getRelativePathname());
                $top = explode('/', $relative)[0];
                if ($file->getFilename() === '.gitignore' || ($disk === 'private' && in_array($top, (array) config('install.backups.skip_private'), true))) {
                    continue;
                }
                if ($backups !== '' && str_starts_with((string) $file->getRealPath(), $backups.DIRECTORY_SEPARATOR)) {
                    continue;
                }
                $out["$disk/$relative"] = $file->getPathname();
            }
        }

        return $out;
    }

    private function workFolder(): string
    {
        $dir = storage_path('framework/backup-'.Str::random(12));
        File::ensureDirectoryExists($dir, 0700);

        return $dir;
    }
}
