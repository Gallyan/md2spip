<?php

declare(strict_types=1);

use App\Http\Controllers\ContactRedirectController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StatsController;
use App\Http\Controllers\StatsJsonController;
use App\Livewire\MarkdownToSpipPage;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

// French (default locale)
Route::middleware('setlocale:fr')->group(function (): void {
    Route::get('/', MarkdownToSpipPage::class)->name('home');
    Route::view('/guide', 'guide')->name('guide');
    Route::view('/mentions-legales', 'mentions-legales')->name('legal');
    Route::get('/stats', StatsController::class)->name('stats');
    Route::get('/contact', ContactRedirectController::class)->name('contact');
});

// English
Route::middleware('setlocale:en')->prefix('en')->name('en.')->group(function (): void {
    Route::get('/', MarkdownToSpipPage::class)->name('home');
    Route::view('/guide', 'guide')->name('guide');
    Route::view('/legal', 'mentions-legales')->name('legal');
    Route::get('/stats', StatsController::class)->name('stats');
    Route::get('/contact', ContactRedirectController::class)->name('contact');
});

Route::get('/sitemap.xml', SitemapController::class);
Route::get('/stats.json', StatsJsonController::class)->name('stats.json');

Route::get('/robots.txt', function () {
    $body = "User-agent: *\n"
        ."Disallow: /mentions-legales\n"
        ."Disallow: /stats\n"
        ."Disallow: /contact\n"
        ."Disallow: /en/legal\n"
        ."Disallow: /en/stats\n"
        ."Disallow: /en/contact\n"
        ."\n"
        .'Sitemap: '.url('/sitemap.xml')."\n";

    return Response::make($body, 200, ['Content-Type' => 'text/plain']);
});
