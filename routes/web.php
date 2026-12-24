<?php

declare(strict_types=1);

use App\Http\Controllers\Public\BlogController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LeadSubmissionController;
use App\Http\Controllers\Public\ProjectController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Public\TrackingController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

// Non-localized SEO & throttled public endpoints
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/csrf-token', static fn () => response()->json(['token' => csrf_token()]))
    ->middleware('throttle:60,1')
    ->name('public.csrf');

Route::post('/leads', [LeadSubmissionController::class, 'store'])
    ->middleware(['throttle:leads'])
    ->name('public.leads.store');

Route::post('/t/event', [TrackingController::class, 'store'])
    ->middleware(['throttle:tracking'])
    ->name('public.tracking.store');

Route::get('/projects/{project:slug}/brochure', [ProjectController::class, 'downloadBrochure'])
    ->middleware(['throttle:brochure'])
    ->name('public.projects.brochure');

// Canonical SEO redirect: /ar/* -> /* (Arabic is default root locale; strip backslashes to prevent open redirects)
Route::get('/ar/{any?}', static function (?string $any = null): RedirectResponse {
    $safePath = ltrim(str_replace('\\', '', (string) $any), '/');

    return redirect('/'.$safePath, 301);
})->where('any', '.*');

$registerPublicPages = static function (string $namePrefix = ''): void {
    Route::get('/', [HomeController::class, 'index'])->name($namePrefix.'public.home');
    Route::get('/projects', [ProjectController::class, 'index'])->name($namePrefix.'public.projects.index');
    Route::get('/projects/{project:slug}', [ProjectController::class, 'show'])->name($namePrefix.'public.projects.show');
    Route::get('/blog', [BlogController::class, 'index'])->name($namePrefix.'public.blog.index');
    Route::get('/blog/{post:slug}', [BlogController::class, 'show'])->name($namePrefix.'public.blog.show');
    Route::get('/contact', [ContactController::class, 'index'])->name($namePrefix.'public.contact');
};

// Default Arabic Public Website (RTL) on `/`
Route::middleware(['public.locale:ar'])->group(static function () use ($registerPublicPages): void {
    $registerPublicPages('');
});

// English Public Website (LTR) on `/en`
Route::prefix('en')->middleware(['public.locale:en'])->group(static function () use ($registerPublicPages): void {
    $registerPublicPages('en.');
});

// Co-Owners Transparency Portal
require __DIR__.'/portal.php';

// Executive Arabic Admin Dashboard
require __DIR__.'/admin.php';
