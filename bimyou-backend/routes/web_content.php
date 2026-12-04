<?php

// Public content routes (FAQ, professional profiles, sitemap, robots).
// Loaded from routes/web.php.

use App\Http\Controllers\Web\FaqController;
use App\Http\Controllers\Web\ProfessionalController;
use App\Http\Controllers\Web\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/professionals/{user}', [ProfessionalController::class, 'show'])
    ->whereNumber('user')
    ->name('professionals.show');

Route::get('/faq', FaqController::class)->name('faq');

// robots.txt and sitemap.xml are generated: public/robots.txt must not exist (a static file would win).
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
