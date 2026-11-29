<?php

use App\Http\Controllers\ArticleStudioController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\ChildrenController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\GameItemController;
use App\Http\Controllers\GameNightController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\MadeGameController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\OfflineController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\PlayController;
use App\Http\Controllers\PrototypePageController;
use App\Http\Controllers\SermonLookupController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShellController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\VillageController;
use App\Http\Controllers\WhoController;
use App\Support\Role;
use Illuminate\Support\Facades\Route;

// Every route here passes through EnsureSetupComplete (bootstrap/app.php):
// until first-run setup is done they all lead to /setup.
//
// Signed out, only "/", "/setup", invitation links and "/up" can be used.
// "Who's playing?" is for browsers that remember someone; elsewhere it sends
// visitors to "/". Every other route declares the roles it needs with
// App\Support\Role (tests/Feature/RouteRolesTest.php checks this).

Route::get('/', LandingController::class)->name('landing');

// First-run setup. Gone (404) once setup is complete.
Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:20,1')->name('setup.store');

// Invitation links: an adult opens theirs, chooses a picture and a PIN.
Route::middleware('throttle:invite')->group(function () {
    Route::get('/invite/{token}', [InvitationController::class, 'show'])->name('invite');
    Route::post('/invite/{token}', [InvitationController::class, 'accept'])->name('invite.accept');
});

// "Who's playing?": signing in on a remembered browser, and changing player.
Route::get('/who', [WhoController::class, 'index'])->name('who');
Route::get('/who/{person}', [WhoController::class, 'pin'])->whereNumber('person')->name('who.pin');
Route::post('/who/{person}', [WhoController::class, 'choose'])->whereNumber('person')->middleware('throttle:pin')->name('who.choose');
Route::post('/sign-out', [WhoController::class, 'signOut'])->middleware(Role::ANYONE)->name('sign-out');

// The family space.
Route::middleware(Role::ANYONE)->group(function () {
    Route::get('/home', [ShellController::class, 'home'])->name('home');
    // The game library (Milestone 4).
    Route::get('/play', [PlayController::class, 'index'])->name('play');
    Route::get('/play/{game}', [PlayController::class, 'show'])->where('game', '[a-z0-9-]+')->name('play.game');
    // Quiz packs: their page, solo practice and saving as a file (Milestone 5).
    Route::get('/packs/{pack}', [PackController::class, 'show'])->whereNumber('pack')->name('packs.show');
    Route::get('/practice/{pack}', [PackController::class, 'practice'])->whereNumber('pack')->name('practice');
    Route::post('/practice/{pack}', [PackController::class, 'answer'])->whereNumber('pack')->name('practice.answer');
    // The Studio: anyone can write a quiz; a child's waits for a grown-up.
    Route::get('/studio', [StudioController::class, 'index'])->name('studio');
    Route::post('/studio', [StudioController::class, 'create'])->middleware('throttle:30,1')->name('studio.create');
    Route::get('/studio/{pack}', [StudioController::class, 'edit'])->whereNumber('pack')->name('studio.edit');
    Route::put('/studio/{pack}', [StudioController::class, 'update'])->whereNumber('pack')->name('studio.update');
    Route::post('/studio/{pack}/draft', [StudioController::class, 'autosave'])->whereNumber('pack')->middleware('throttle:120,1')->name('studio.autosave');
    Route::delete('/studio/{pack}', [StudioController::class, 'destroy'])->whereNumber('pack')->name('studio.destroy');
    Route::get('/studio/sermons', [SermonLookupController::class, 'catalogue'])->middleware('throttle:120,1')->name('studio.sermons');
    Route::get('/studio/sermons/{code}/{number}', [SermonLookupController::class, 'paragraph'])->where('code', '[0-9A-Za-z-]+')->whereNumber('number')->name('studio.paragraph');
    Route::get('/studio/text', [SermonLookupController::class, 'search'])->middleware('throttle:60,1')->name('studio.text');
    // The live quiz (Milestone 6): host, join by code, play. The protocol is in
    // docs/BUILD-PLAN.md, section 4; App\Live\LiveGames owns the game.
    Route::post('/live', [LiveController::class, 'host'])->middleware('throttle:20,1')->name('live.host');
    Route::post('/live/join', [LiveController::class, 'join'])->middleware('throttle:30,1')->name('live.join');
    Route::get('/join', [LiveController::class, 'joinLink'])->middleware('throttle:30,1')->name('live.join-link');
    Route::prefix('/live/{code}')->where(['code' => '[0-9]{6}'])->group(function () {
        Route::get('/', [LiveController::class, 'show'])->name('live.show');
        Route::get('/state', [LiveController::class, 'state'])->middleware('throttle:live')->name('live.state');
        Route::post('/answer', [LiveController::class, 'answer'])->middleware('throttle:live')->name('live.answer');
        Route::post('/advance', [LiveController::class, 'advance'])->middleware('throttle:live')->name('live.advance');
        Route::post('/react', [LiveController::class, 'react'])->middleware('throttle:30,1')->name('live.react');
        Route::get('/quote', [LiveController::class, 'quote'])->middleware('throttle:live')->name('live.quote');
    });
    // The socket's sign-in to a game's presence channel (routes/channels.php).
    Route::post('/broadcasting/auth', [LiveController::class, 'socketAuth'])->middleware('throttle:live')->name('live.socket-auth');
    // Game nights (Milestone 7): everyone sees them in their own time, asks
    // to be reminded, and joins the lobby its host opens.
    Route::get('/nights', [GameNightController::class, 'index'])->name('nights');
    Route::prefix('/nights/{night}')->whereNumber('night')->group(function () {
        Route::post('/remind', [GameNightController::class, 'remind'])->middleware('throttle:30,1')->name('nights.remind');
        Route::delete('/remind', [GameNightController::class, 'forget'])->middleware('throttle:30,1')->name('nights.forget');
        Route::get('/calendar', [GameNightController::class, 'calendar'])->middleware('throttle:30,1')->name('nights.calendar');
        Route::get('/lobby', [GameNightController::class, 'lobby'])->middleware('throttle:60,1')->name('nights.lobby');
    });
    // The credits: the sermon library, its licence and the King James Version.
    Route::view('/credits', 'credits', ['screen' => 'credits'])->name('credits');
    // The league (Milestone 8): players, houses and badges, season by
    // season; and classic games saying they are finished.
    Route::get('/league', [LeagueController::class, 'index'])->name('league');
    Route::post('/scores/classic', [LeagueController::class, 'classic'])->middleware('throttle:30,1')->name('scores.classic');
    // The Village (Milestone 9): a house for every home, who is there and
    // where they walk, knocks, notes and each home's inbox.
    Route::get('/village', [VillageController::class, 'index'])->name('village');
    Route::post('/village/here', [VillageController::class, 'here'])->middleware('throttle:live')->name('village.here');
    // Steps are limited to four a second by App\Support\Village itself.
    Route::post('/village/move', [VillageController::class, 'move'])->name('village.move');
    // Leaving is sent as the page closes, often beside the next page's own requests.
    Route::post('/village/leave', [VillageController::class, 'leave'])->name('village.leave');
    Route::post('/village/knock', [VillageController::class, 'knock'])->middleware('throttle:20,1')->name('village.knock');
    Route::get('/village/note/{home}', [VillageController::class, 'noteForm'])->whereNumber('home')->name('village.note');
    Route::post('/village/notes', [VillageController::class, 'storeNote'])->middleware('throttle:20,1')->name('village.notes.store');
    Route::get('/village/inbox', [VillageController::class, 'inbox'])->name('village.inbox');
    // Discover, the family encyclopedia (Milestone 10): browse, search, read,
    // the timeline and the atlas. Everyone signed in reads; grown-ups write.
    Route::get('/discover', [DiscoverController::class, 'index'])->name('discover');
    Route::get('/discover/timeline', [DiscoverController::class, 'timeline'])->name('discover.timeline');
    Route::get('/discover/atlas', [DiscoverController::class, 'atlas'])->name('discover.atlas');
    Route::get('/discover/{article}', [DiscoverController::class, 'show'])->whereNumber('article')->name('discover.show');
    Route::get('/discover/{article}/picture', [DiscoverController::class, 'picture'])->whereNumber('article')->name('discover.picture');
    // The Bible and Message games made for the platform (Milestone 11): each
    // is one page, opened in the Play screen's frame like the classic games.
    Route::get('/games/{slug}', [MadeGameController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('made.show');
    // Offline and data saver (Milestone 12): a person's own data saver
    // choice, the installable app's manifest, and the page the service
    // worker (public/sw.js) shows for pages that need a connection.
    Route::post('/me/data-saver', [MeController::class, 'dataSaver'])->middleware('throttle:30,1')->name('me.data-saver');
    Route::get('/manifest.webmanifest', [OfflineController::class, 'manifest'])->name('manifest');
    Route::get('/offline', [OfflineController::class, 'page'])->name('offline');
    // The design prototype, kept as a reference (Milestone 1).
    Route::get('/platform', [PrototypePageController::class, 'platform'])->name('prototype.platform');
});

// Adults look after their own children's profiles.
Route::middleware(Role::GROWN_UP)->group(function () {
    Route::get('/children', [ChildrenController::class, 'index'])->name('children');
    Route::get('/children/new', [ChildrenController::class, 'create'])->name('children.create');
    Route::post('/children', [ChildrenController::class, 'store'])->name('children.store');
    Route::get('/children/{child}', [ChildrenController::class, 'edit'])->whereNumber('child')->name('children.edit');
    Route::put('/children/{child}', [ChildrenController::class, 'update'])->whereNumber('child')->name('children.update');
    // Packs as files, flags, and approving children's quizzes (Milestone 5).
    Route::get('/packs/{pack}/export', [PackController::class, 'export'])->whereNumber('pack')->name('packs.export');
    Route::post('/flags', [PackController::class, 'flag'])->middleware('throttle:30,1')->name('flags.store');
    Route::post('/studio/import', [StudioController::class, 'import'])->middleware('throttle:20,1')->name('studio.import');
    Route::post('/studio/{pack}/approve', [StudioController::class, 'approve'])->whereNumber('pack')->name('studio.approve');
    Route::post('/studio/{pack}/reject', [StudioController::class, 'reject'])->whereNumber('pack')->name('studio.reject');
    // Writing Discover articles in the Studio (Milestone 10).
    Route::post('/studio/articles', [ArticleStudioController::class, 'create'])->middleware('throttle:30,1')->name('studio.articles.create');
    Route::prefix('/studio/articles/{article}')->whereNumber('article')->group(function () {
        Route::get('/', [ArticleStudioController::class, 'edit'])->name('studio.articles.edit');
        Route::put('/', [ArticleStudioController::class, 'update'])->middleware('throttle:60,1')->name('studio.articles.update');
        Route::post('/draft', [ArticleStudioController::class, 'autosave'])->middleware('throttle:120,1')->name('studio.articles.autosave');
        Route::delete('/', [ArticleStudioController::class, 'destroy'])->name('studio.articles.destroy');
    });
    // Flagging one item of a Bible or Message game, from inside the game (Milestone 11).
    Route::post('/games/items/{item}/flag', [MadeGameController::class, 'flag'])->whereNumber('item')->middleware('throttle:30,1')->name('made.flag');
    // Planning game nights (Milestone 7), in the creator's own time zone.
    Route::get('/nights/new', [GameNightController::class, 'create'])->name('nights.create');
    Route::post('/nights', [GameNightController::class, 'store'])->middleware('throttle:30,1')->name('nights.store');
    Route::get('/nights/times', [GameNightController::class, 'times'])->middleware('throttle:120,1')->name('nights.times');
    Route::prefix('/nights/{night}')->whereNumber('night')->group(function () {
        Route::get('/edit', [GameNightController::class, 'edit'])->name('nights.edit');
        Route::put('/', [GameNightController::class, 'update'])->name('nights.update');
        Route::delete('/', [GameNightController::class, 'destroy'])->name('nights.destroy');
        Route::post('/host', [GameNightController::class, 'host'])->middleware('throttle:20,1')->name('nights.host');
    });
});

// A steward removes any note left in the Village (Milestone 9).
Route::middleware(Role::STEWARD)->group(function () {
    Route::delete('/village/notes/{note}', [VillageController::class, 'destroyNote'])->whereNumber('note')->name('village.notes.destroy');
    // Adding, correcting and removing the Bible and Message games' items
    // (Milestone 11), with the Studio's sermon and Scripture pickers.
    Route::get('/studio/games/{game}/new', [GameItemController::class, 'create'])->where('game', '[a-z0-9-]+')->name('game-items.create');
    Route::post('/studio/games/{game}', [GameItemController::class, 'store'])->where('game', '[a-z0-9-]+')->middleware('throttle:60,1')->name('game-items.store');
    Route::get('/studio/game-items/{item}', [GameItemController::class, 'edit'])->whereNumber('item')->name('game-items.edit');
    Route::put('/studio/game-items/{item}', [GameItemController::class, 'update'])->whereNumber('item')->middleware('throttle:60,1')->name('game-items.update');
    Route::delete('/studio/game-items/{item}', [GameItemController::class, 'destroy'])->whereNumber('item')->name('game-items.destroy');
    // Downloading a backup kept on the server (Milestone 13; made on Backups).
    Route::get('/backups/{name}', [BackupController::class, 'download'])->where('name', '[a-z0-9-]+\.zip')->middleware('throttle:20,1')->name('backups.download');
});

// The existing games are static files in public/classic/, served directly by
// the web server. Their "All games" links point at index.html beside them,
// which is the Play screen (Milestone 4); signed out, that leads on to "/".
Route::redirect('/classic', '/');
Route::redirect('/classic/index.html', '/play');

// Addresses from the old static site keep working: /ark.html, /assets/...
Route::get('/{page}.html', function (string $page) {
    if ($page === 'index') {
        return redirect('/', 301);
    }
    if ($page === 'platform') {
        return redirect('/platform', 301);
    }
    abort_unless(is_file(public_path("classic/{$page}.html")), 404);

    return redirect("/classic/{$page}.html", 301);
})->where('page', '[a-z0-9-]+');

Route::get('/assets/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);
    abort_unless(is_file(public_path("classic/assets/{$path}")), 404);

    return redirect("/classic/assets/{$path}", 301);
})->where('path', '[A-Za-z0-9._/-]+');

// Filament registers download routes for exports and imports, which this app
// does not use (there are no `exports` or `imports` tables). Registered again
// here, under the same names, they are for stewards only and answer 404, so a
// signed-out visitor is redirected instead of meeting a server error.
Route::middleware(Role::STEWARD)->prefix('filament')->name('filament.')->group(function () {
    Route::get('/exports/{export}/download', fn () => abort(404))->name('exports.download');
    Route::get('/imports/{import}/failed-rows/download', fn () => abort(404))->name('imports.failed-rows.download');
});

// Unknown addresses: a plain 404, but still sent to /setup on a fresh install.
Route::fallback(fn () => abort(404));
