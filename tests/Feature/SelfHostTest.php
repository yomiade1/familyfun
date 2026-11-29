<?php

/*
 * Milestone 13: backups and restoring, update safety, demo mode and the
 * Health page. These tests build and empty the database themselves (no
 * RefreshDatabase transaction), so restoring can drop and make tables.
 */

use App\Filament\Pages\Backups as BackupsPage;
use App\Filament\Pages\Health as HealthPage;
use App\Filament\Pages\Settings as SettingsPage;
use App\Models\Game;
use App\Models\GameNight;
use App\Models\Home;
use App\Models\Note;
use App\Models\Pack;
use App\Models\Person;
use App\Models\Question;
use App\Models\Score;
use App\Support\Backups;
use App\Support\Demo;
use App\Support\Settings;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Artisan::call('migrate:fresh', ['--force' => true]);
    $this->storage = sys_get_temp_dir().'/ff-selfhost-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($this->storage.'/app/private');
    File::ensureDirectoryExists($this->storage.'/app/public');
    File::ensureDirectoryExists($this->storage.'/framework');
    $this->realStorage = storage_path();
    app()->useStoragePath($this->storage);
    config(['install.backups.path' => $this->storage.'/app/backups']);
});

afterEach(function () {
    app()->useStoragePath($this->realStorage);
    File::deleteDirectory($this->storage);
    Artisan::call('migrate:fresh', ['--force' => true]);
});

/** A family with a bit of everything the plan names: people, homes, packs, scores and notes. */
function familyWithEverything(): array
{
    $steward = completeSetup();
    $home = Home::factory()->create(['name' => 'Lagos home']);
    $mum = Person::factory()->create(['name' => 'Mama Bisi', 'home_id' => $home->id]);
    $child = Person::factory()->create(['name' => 'Tayo', 'role' => Person::CHILD, 'guardian_id' => $mum->id, 'home_id' => $home->id, 'birth_year' => 2018]);
    $pack = Pack::query()->create(['title' => 'Our quiz', 'shelf' => 'learning', 'status' => 'approved', 'author_id' => $mum->id, 'origin' => 'family']);
    Question::query()->create(['pack_id' => $pack->id, 'text' => 'How many days in a week?', 'answers' => ['5', '6', '7', '8'], 'correct' => 2, 'sort_order' => 1]);
    $game = Game::query()->create(['slug' => 'ark', 'title' => 'Ark', 'description' => 'A game', 'shelf' => 'bible', 'type' => 'classic', 'path' => 'classic/ark.html']);
    Score::query()->create(['person_id' => $child->id, 'source' => 'classic', 'game_id' => $game->id, 'points' => 20, 'played_at' => now()->subDay()]);
    Score::query()->create(['person_id' => $mum->id, 'source' => 'live', 'pack_id' => $pack->id, 'points' => 35, 'quiz_score' => 600, 'played_at' => now()]);
    Note::query()->create(['from_id' => $mum->id, 'home_id' => $home->id, 'kind' => 'note', 'text' => 'Supper at seven']);
    Note::query()->create(['from_id' => $child->id, 'home_id' => $home->id, 'kind' => 'note', 'phrase_key' => 'hello']);
    File::ensureDirectoryExists(storage_path('app/private/articles'));
    File::put(storage_path('app/private/articles/picture.webp'), 'not really a picture');
    File::put(storage_path('app/public/hello.txt'), 'public file');
    File::ensureDirectoryExists(storage_path('app/private/livewire-tmp'));
    File::put(storage_path('app/private/livewire-tmp/passing.txt'), 'only passing through');

    return compact('steward', 'home', 'mum', 'child', 'pack');
}

/** What a restore must give back, table by table. */
function familySnapshot(): array
{
    $out = [];
    foreach (['people', 'homes', 'packs', 'questions', 'scores', 'notes', 'settings', 'games'] as $table) {
        $out[$table] = DB::table($table)->orderBy(Schema::hasColumn($table, 'id') ? 'id' : 'key')->get()->map(fn ($r) => (array) $r)->all();
    }

    return $out;
}

it('makes one archive with the database, the uploads and a manifest', function () {
    familyWithEverything();
    $path = app(Backups::class)->create('manual');

    expect(basename($path))->toMatch(Backups::NAME);
    $zip = new ZipArchive;
    expect($zip->open($path))->toBeTrue();
    $names = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $names[] = $zip->getNameIndex($i);
    }
    $manifest = json_decode($zip->getFromName('manifest.json'), true);
    $zip->close();

    expect($names)->toContain('database/people.jsonl', 'database/homes.jsonl', 'database/scores.jsonl', 'database/notes.jsonl', 'files/private/articles/picture.webp', 'files/public/hello.txt')
        ->not->toContain('database/sessions.jsonl', 'database/cache.jsonl', 'database/sermon_paragraphs.jsonl', 'files/private/livewire-tmp/passing.txt');
    expect($manifest['app'])->toBe('familyfun')
        ->and($manifest['version'])->toBe(config('install.version'))
        ->and($manifest['tables']['people'])->toBe(3)
        ->and($manifest['migrations'])->toBe(DB::table('migrations')->orderBy('id')->pluck('migration')->all());
});

it('restores a backup into a fresh install: people, homes, packs, scores and notes', function () {
    familyWithEverything();
    $before = familySnapshot();
    $path = app(Backups::class)->create('manual');

    // A fresh install: empty database, no uploads.
    Artisan::call('migrate:fresh', ['--force' => true]);
    File::cleanDirectory(storage_path('app/private'));
    File::cleanDirectory(storage_path('app/public'));
    expect(Person::query()->count())->toBe(0);

    expect(Artisan::call('familyfun:restore', ['backup' => $path, '--force' => true, '--no-safety-backup' => true]))->toBe(0);

    expect(familySnapshot())->toEqual($before);
    expect(File::get(storage_path('app/private/articles/picture.webp')))->toBe('not really a picture')
        ->and(File::get(storage_path('app/public/hello.txt')))->toBe('public file');
    expect(Person::query()->where('name', 'Tayo')->first()->guardian->name)->toBe('Mama Bisi');
    expect(app(Settings::class)->familyName())->toBe('The Adeyemi Family');
    // New rows continue after the restored ones.
    $new = Person::factory()->create();
    expect($new->id)->toBeGreaterThan(collect($before['people'])->max('id'));
});

it('restores by name from the backups folder, backing up what was there first', function () {
    familyWithEverything();
    $path = app(Backups::class)->create('manual');
    Person::query()->where('name', 'Tayo')->delete();

    expect(Artisan::call('familyfun:restore', ['backup' => basename($path), '--force' => true]))->toBe(0);

    expect(Person::query()->where('name', 'Tayo')->exists())->toBeTrue();
    expect(collect(app(Backups::class)->list())->pluck('reason'))->toContain('before-restore');
});

it('refuses to restore something that is not a backup, or one from a newer release', function () {
    familyWithEverything();
    $junk = storage_path('junk.zip');
    $zip = new ZipArchive;
    $zip->open($junk, ZipArchive::CREATE);
    $zip->addFromString('hello.txt', 'hi');
    $zip->close();
    expect(Artisan::call('familyfun:restore', ['backup' => $junk, '--force' => true]))->toBe(1);

    $path = app(Backups::class)->create('manual');
    $zip->open($path);
    $manifest = json_decode($zip->getFromName('manifest.json'), true);
    $manifest['migrations'][] = '2099_01_01_000000_from_the_future';
    $zip->addFromString('manifest.json', json_encode($manifest));
    $zip->close();
    expect(Artisan::call('familyfun:restore', ['backup' => $path, '--force' => true]))->toBe(1);
    expect(Artisan::output())->toContain('newer Family Fun');
    expect(Person::query()->count())->toBe(3);
});

it('restores a backup made before newer migrations and brings it up to date', function () {
    familyWithEverything();
    $path = app(Backups::class)->create('manual');
    // Pretend the backup was made before the last migration (Milestone 12's data saver column).
    $zip = new ZipArchive;
    $zip->open($path);
    $manifest = json_decode($zip->getFromName('manifest.json'), true);
    $last = array_pop($manifest['migrations']);
    expect($last)->toBe('2026_12_08_000001_add_data_saver_to_people');
    $zip->addFromString('manifest.json', json_encode($manifest));
    $rows = array_map(function ($line) {
        $row = json_decode($line, true);
        unset($row['data_saver']);

        return json_encode($row);
    }, array_filter(explode("\n", $zip->getFromName('database/people.jsonl'))));
    $zip->addFromString('database/people.jsonl', implode("\n", $rows)."\n");
    $zip->close();

    Artisan::call('migrate:fresh', ['--force' => true]);
    expect(Artisan::call('familyfun:restore', ['backup' => $path, '--force' => true, '--no-safety-backup' => true]))->toBe(0);

    expect(DB::table('migrations')->pluck('migration'))->toContain($last);
    expect(Schema::hasColumn('people', 'data_saver'))->toBeTrue();
    expect(Person::query()->pluck('name')->all())->toContain('Mama Bisi', 'Tayo');
});

it('keeps seven days of backups, and always the newest', function () {
    $store = app(Backups::class);
    $folder = $store->folder();
    foreach ([1, 3, 6, 8, 10] as $days) {
        File::put($folder.'/familyfun-'.now('UTC')->subDays($days)->format('Ymd-His').'-nightly.zip', 'x');
    }
    File::put($folder.'/notes.txt', 'not a backup');
    expect($store->prune())->toBe(2);
    expect(count($store->list()))->toBe(3)->and(is_file($folder.'/notes.txt'))->toBeTrue();

    // Even when every backup is old, the newest stays.
    File::cleanDirectory($folder);
    File::put($folder.'/familyfun-'.now('UTC')->subDays(20)->format('Ymd-His').'-nightly.zip', 'x');
    File::put($folder.'/familyfun-'.now('UTC')->subDays(30)->format('Ymd-His').'-nightly.zip', 'x');
    expect($store->prune())->toBe(1)->and(count($store->list()))->toBe(1);
});

it('makes a nightly backup on the schedule', function () {
    $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
        ->filter(fn ($e) => str_contains((string) $e->command, 'familyfun:backup'));

    expect($events)->toHaveCount(1);
    expect($events->first()->command)->toContain('--reason=nightly')->toContain('--prune');
    expect($events->first()->expression)->toBe('30 2 * * *');
});

it('lets a steward make and download a backup, and keeps it from everyone else', function () {
    ['steward' => $steward, 'mum' => $mum] = familyWithEverything();

    $this->actingAs($steward)->get('/steward/backups')->assertOk()->assertSee('No backup has been made yet.');
    Livewire::actingAs($steward)->test(BackupsPage::class)->callAction('make')->assertRedirect();
    $backup = app(Backups::class)->latest();
    expect($backup['reason'])->toBe('manual');

    $this->actingAs($steward)->get('/steward/backups')->assertOk()->assertSee('Made by a steward')->assertSee('/backups/'.$backup['name']);
    $response = $this->actingAs($steward)->get('/backups/'.$backup['name']);
    $response->assertOk()->assertHeader('Content-Type', 'application/zip');
    expect($response->headers->get('Content-Disposition'))->toContain($backup['name']);

    $this->actingAs($mum)->get('/backups/'.$backup['name'])->assertForbidden();
    $this->actingAs($mum)->get('/steward/backups')->assertForbidden();
    $this->actingAs($steward)->get('/backups/familyfun-20260101-000000-manual.zip')->assertNotFound();
    $this->actingAs($steward)->get('/backups/..%2F.env')->assertNotFound();
});

it('refuses to start on a database newer than the code, and backs up before migrating', function () {
    familyWithEverything();

    // Nothing to do: no backup.
    expect(Artisan::call('familyfun:before-migrate'))->toBe(0);
    expect(app(Backups::class)->list())->toBe([]);

    // A migration still to run: a backup first.
    DB::table('migrations')->where('migration', '2026_12_08_000001_add_data_saver_to_people')->delete();
    expect(Artisan::call('familyfun:before-migrate'))->toBe(0);
    expect(app(Backups::class)->latest()['reason'])->toBe('before-update');

    // A migration this code does not know: refuse.
    DB::table('migrations')->insert(['migration' => '2099_01_01_000000_from_the_future', 'batch' => 9]);
    expect(Artisan::call('familyfun:before-migrate'))->toBe(2);
    expect(Artisan::output())->toContain('newer release');
});

it('does nothing before migrating a brand-new install', function () {
    Schema::dropAllTables();
    expect(Artisan::call('familyfun:before-migrate'))->toBe(0);
    expect(app(Backups::class)->list())->toBe([]);
});

it('fills an empty install with the sample family and takes it all away again', function () {
    $steward = completeSetup();
    $tables = ['homes', 'people', 'scores', 'notes', 'game_nights', 'game_night_person', 'badge_person', 'live_games', 'live_players'];
    $count = fn () => collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    $empty = $count();

    Livewire::actingAs($steward)->test(SettingsPage::class)->callAction('demoOn');

    expect(app(Demo::class)->isOn())->toBeTrue();
    expect(Home::query()->count())->toBe(10)
        ->and(Person::query()->count())->toBe(11)
        ->and(Person::query()->where('role', Person::CHILD)->whereNull('guardian_id')->exists())->toBeFalse()
        ->and(Person::query()->where('name', 'Kemi')->first()->home->city)->toBe('London')
        ->and(Note::query()->count())->toBe(6)
        ->and(GameNight::query()->count())->toBe(1);
    // The league shows the sample family.
    $this->actingAs($steward)->get('/league')->assertOk()->assertSee('Grandma Ruth')->assertSee('Kemi');
    $this->actingAs($steward)->get('/village')->assertOk()->assertSee('Vancouver');

    // Meanwhile someone plays with the sample family.
    $zara = Person::query()->where('name', 'Zara')->first();
    DB::table('game_night_person')->insert(['game_night_id' => GameNight::query()->first()->id, 'person_id' => $zara->id]);
    DB::table('badge_person')->insert(['badge_id' => DB::table('badges')->insertGetId(['key' => 'test', 'icon' => '⭐']), 'person_id' => $zara->id, 'awarded_at' => now()]);
    Note::query()->create(['from_id' => $zara->id, 'home_id' => Home::query()->first()->id, 'kind' => 'knock']);

    Livewire::actingAs($steward)->test(SettingsPage::class)->callAction('demoOff');

    expect(app(Demo::class)->isOn())->toBeFalse();
    expect($count())->toBe($empty);
    expect(Person::query()->pluck('id')->all())->toBe([$steward->id]);
    expect(app(Settings::class)->demo())->toBeNull();
});

it('fills only an empty install', function () {
    $steward = completeSetup();
    Home::factory()->create();

    Livewire::actingAs($steward)->test(SettingsPage::class)->callAction('demoOn')->assertNotified(__('demo.not_empty'));
    expect(app(Demo::class)->isOn())->toBeFalse()->and(Person::query()->count())->toBe(1);
});

it('keeps what a steward added while demo mode was on', function () {
    $steward = completeSetup();
    app(Demo::class)->on();
    $home = Home::factory()->create(['name' => 'Real home']);
    $real = Person::factory()->create(['name' => 'Real cousin', 'home_id' => $home->id]);

    app(Demo::class)->off();

    expect(Person::query()->pluck('name')->sort()->values()->all())->toBe(['Auntie Ada', 'Real cousin'])
        ->and(Home::query()->pluck('name')->all())->toBe(['Real home'])
        ->and($real->fresh()->home_id)->toBe($home->id);
});

it('shows the version, the last backup, disk space and the live connection on Health', function () {
    $steward = completeSetup();
    $this->actingAs($steward)->get('/steward/health')->assertOk()
        ->assertSee('Family Fun '.config('install.version'))
        ->assertSee('None yet.')
        ->assertSee('free of')
        ->assertSee('Turned off on this install.');

    app(Backups::class)->create('manual');
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => 9, 'scheme' => 'http'], 'broadcasting.connections.reverb.key' => 'familyfun']);
    $html = $this->actingAs($steward)->get('/steward/health')->assertOk()
        ->assertDontSee('None yet.')
        ->assertSee('The live connection server is not answering.')
        ->assertSee('data-key="familyfun"', false)
        ->getContent();
    expect($html)->toContain('/app/health.js?v=');
    expect(Livewire::actingAs($steward)->test(HealthPage::class))->not->toBeNull();

    $this->actingAs(Person::factory()->create())->get('/steward/health')->assertForbidden();
});

it('knows which release it is', function () {
    expect(config('install.version'))->toBe(trim(file_get_contents(base_path('VERSION'))))
        ->and(config('install.version'))->toMatch('/^\d+\.\d+\.\d+$/');
});
