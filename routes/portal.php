<?php

declare(strict_types=1);

use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\DashboardController;
use Illuminate\Support\Facades\Route;

// Co-Owners Transparency Portal (/portal) — Dedicated `member` Guard (Isolated from Admin `web` Guard)
Route::prefix('portal')->middleware(['portal.locale'])->name('portal.')->group(function (): void {
    Route::get('/locale/{locale}', [AuthController::class, 'switchLocale'])
        ->whereIn('locale', ['ar', 'en'])
        ->name('locale');

    Route::middleware('guest:member')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:portal-login')
            ->name('login.store');
    });

    Route::middleware(['auth:member', 'active.member'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::patch('/password', [DashboardController::class, 'updatePassword'])->name('password.update');

        Route::get('/payments/{payment}/receipt', [DashboardController::class, 'downloadPaymentReceipt'])
            ->name('payments.receipt');

        Route::get('/unions/{union}/ledger/{entry}/attachment', [DashboardController::class, 'downloadLedgerAttachment'])
            ->name('unions.ledger.attachment');
        Route::get('/unions/{union}/documents/{document}', [DashboardController::class, 'downloadDocument'])
            ->name('unions.documents.download');

        Route::post('/unions/{union}/issues', [DashboardController::class, 'storeIssue'])
            ->middleware('throttle:portal-interact')
            ->name('unions.issues.store');
        Route::post('/unions/{union}/issues/{issue}/comments', [DashboardController::class, 'storeComment'])
            ->middleware('throttle:portal-interact')
            ->name('unions.issues.comments.store');
    });
});
