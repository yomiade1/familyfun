<?php

/*
 * Milestone 13's upgrade test: a database from each earlier milestone's
 * schema upgrades to this release without loss. Each fixture
 * (tests/fixtures/upgrade/, made by scripts/make-upgrade-fixtures from that
 * milestone's own migrations in git history) has rows in every table and
 * column. A copy is upgraded with this release's migrations; every row must
 * still be there with every value unchanged, and the tables must then be
 * exactly those of a fresh install.
 *
 * It uses its own SQLite connection, whatever the default is; CI's upgrade
 * step covers PostgreSQL from the previous milestone.
 */

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/** @return array<string, list<array<string, mixed>>> every row of every table but migrations */
function upgradeRows(string $connection): array
{
    $db = DB::connection($connection);
    $out = [];
    foreach ($db->select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND name <> 'migrations' AND name NOT LIKE '%_fts%' ORDER BY name") as $t) {
        $out[$t->name] = array_map(fn ($r) => (array) $r, $db->select("SELECT rowid AS __rowid, * FROM \"{$t->name}\" ORDER BY rowid"));
    }

    return $out;
}

/** @return array<string, list<string>> each table's columns */
function upgradeSchema(string $connection): array
{
    $db = DB::connection($connection);
    $out = [];
    foreach ($db->select("SELECT name FROM sqlite_master WHERE type IN ('table') AND name NOT LIKE 'sqlite_%' ORDER BY name") as $t) {
        $out[$t->name] = collect($db->select("PRAGMA table_info(\"{$t->name}\")"))->pluck('name')->sort()->values()->all();
    }

    return $out;
}

function useSqliteFile(string $name, string $file): void
{
    config(["database.connections.$name" => [
        'driver' => 'sqlite', 'database' => $file, 'prefix' => '', 'foreign_key_constraints' => true,
    ]]);
    DB::purge($name);
}

dataset('milestones', array_map(fn ($n) => [$n], range(1, 12)));

it('upgrades a database from milestone :dataset to this release without loss', function (int $milestone) {
    $dir = sys_get_temp_dir().'/ff-upgrade-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($dir);
    try {
        $fixture = base_path(sprintf('tests/fixtures/upgrade/milestone-%02d.sqlite.gz', $milestone));
        expect(is_file($fixture))->toBeTrue();
        File::put("$dir/old.sqlite", gzdecode(File::get($fixture)));
        useSqliteFile('upgrade', "$dir/old.sqlite");

        $before = upgradeRows('upgrade');
        expect(array_sum(array_map('count', $before)))->toBeGreaterThan(0);
        $ranBefore = DB::connection('upgrade')->table('migrations')->count();

        expect(Artisan::call('migrate', ['--database' => 'upgrade', '--force' => true]))->toBe(0);

        // Every migration of this release has run.
        $all = collect(File::glob(database_path('migrations/*.php')))->map(fn ($f) => pathinfo($f, PATHINFO_FILENAME))->sort()->values()->all();
        expect(DB::connection('upgrade')->table('migrations')->orderBy('migration')->pluck('migration')->all())->toBe($all);
        expect(count($all))->toBeGreaterThanOrEqual($ranBefore);

        // Nothing lost: every row, every value it had.
        $after = upgradeRows('upgrade');
        foreach ($before as $table => $rows) {
            expect($after)->toHaveKey($table);
            expect(count($after[$table]))->toBe(count($rows), "$table rows");
            foreach ($rows as $i => $row) {
                expect(array_intersect_key($after[$table][$i], $row))->toEqual($row, "$table row $i");
            }
        }

        // The same tables and columns as a fresh install of this release.
        touch("$dir/fresh.sqlite");
        useSqliteFile('fresh', "$dir/fresh.sqlite");
        Artisan::call('migrate', ['--database' => 'fresh', '--force' => true]);
        expect(upgradeSchema('upgrade'))->toEqual(upgradeSchema('fresh'));
    } finally {
        DB::purge('upgrade');
        DB::purge('fresh');
        File::deleteDirectory($dir);
    }
})->with('milestones');
