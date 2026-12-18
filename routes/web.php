<?php

use App\Http\Controllers\CitizenRequestController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('home');
foreach (['about', 'contact', 'privacy'] as $page) {
    Route::get('/'.$page, [PublicController::class, 'page'])->defaults('page', $page)->name($page);
}
foreach (['activities' => 'my-work', 'events' => 'events', 'announcements' => 'announcements', 'gallery' => 'gallery'] as $kind => $path) {
    Route::get('/'.$path, [PublicController::class, 'index'])->defaults('kind', $kind)->name($kind.'.index');
    Route::get('/'.$path.'/{slug}', [PublicController::class, 'show'])->defaults('kind', $kind)->name($kind.'.show');
}
Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'hi'], true), 404);
    session(['locale' => $locale]);

    return redirect()->route('home');
})->name('locale');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /admin\nDisallow: /login\nDisallow: /citizen-request/confirmation\nSitemap: ".route('sitemap')."\n")->header('Content-Type', 'text/plain'))->name('robots');
Route::get('/citizen-request', [CitizenRequestController::class, 'create'])->name('citizen.create');
Route::post('/citizen-request', [CitizenRequestController::class, 'store'])->middleware('throttle:citizen-submissions')->name('citizen.store');
Route::get('/citizen-request/confirmation', [CitizenRequestController::class, 'confirmation'])->name('citizen.confirmation');

require __DIR__.'/admin.php';
