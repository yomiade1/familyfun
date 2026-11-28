<?php

use App\Http\Controllers\LandingController;
use App\Http\Controllers\PrototypePageController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShellController;
use Illuminate\Support\Facades\Route;

// Every route here passes through EnsureSetupComplete (bootstrap/app.php):
// until first-run setup is done they all lead to /setup.

Route::get('/', LandingController::class)->name('landing');

// First-run setup. Gone (404) once setup is complete.
Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:20,1')->name('setup.store');

// The family space. Signed-in people only.
Route::middleware('auth')->group(function () {
    Route::get('/home', [ShellController::class, 'home'])->name('home');
    foreach (['play', 'village', 'studio', 'league'] as $screen) {
        Route::get("/{$screen}", [ShellController::class, 'soon'])->defaults('screen', $screen)->name($screen);
    }
});

// The design prototype, kept as a reference (Milestone 1).
Route::get('/platform', [PrototypePageController::class, 'platform'])->name('prototype.platform');

// The existing games are static files in public/classic/, served directly by
// the web server. Their "All games" links point at index.html beside them,
// which is the landing page.
Route::redirect('/classic', '/');
Route::redirect('/classic/index.html', '/');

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

// Unknown addresses: a plain 404, but still sent to /setup on a fresh install.
Route::fallback(fn () => abort(404));
