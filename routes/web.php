<?php

use App\Http\Controllers\PrototypePageController;
use Illuminate\Support\Facades\Route;

// Milestone 1: temporary pages that serve the prototype (see the controller).
Route::get('/', [PrototypePageController::class, 'landing'])->name('home');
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
