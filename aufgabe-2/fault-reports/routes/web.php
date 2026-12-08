<?php

use App\Http\Controllers\AccountStatusController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FaultReportController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

// The privacy notice, for everyone (finding D2).
Route::view('/privacy', 'privacy')->name('privacy');

// The legal notice (Impressum), for everyone (§ 18(1) MStV, Part E).
Route::view('/legal-notice', 'legal-notice')->name('legal-notice');

// Sign-in, registration and password reset for people who aren't signed in
// yet. Registering and resetting happen in the browser with Firebase, so their
// pages need no controller.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // Rate limits: AppServiceProvider::defineRateLimits() (finding S2).
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::view('/register', 'auth.register')->name('register');
    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
});

// Everything else needs a signed-in account (finding S1).
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/account/status', AccountStatusController::class)->name('account.status');

    // Reports, including the paid AI suggestion: only for approved accounts.
    Route::middleware('approved')->group(function () {
        Route::get('/', [FaultReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/create', [FaultReportController::class, 'create'])->name('reports.create');
        Route::post('/reports/suggest', [FaultReportController::class, 'suggest'])
            ->middleware('throttle:ai-suggestions')
            ->name('reports.suggest');
        Route::post('/reports', [FaultReportController::class, 'store'])
            ->middleware('throttle:reports')
            ->name('reports.store');
        // Only numbers match, so text like /reports/abc never reaches the
        // database (where it would not be a valid ID).
        Route::get('/reports/{report}', [FaultReportController::class, 'show'])
            ->whereNumber('report')
            ->name('reports.show');
        // Final priority and status: facility team only (FaultReportPolicy).
        Route::patch('/reports/{report}', [FaultReportController::class, 'update'])
            ->whereNumber('report')
            ->name('reports.update');

        // The facility team's approval list (UserPolicy).
        Route::get('/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::post('/registrations/{account}/approve', [RegistrationController::class, 'approve'])
            ->whereNumber('account')
            ->name('registrations.approve');
        Route::post('/registrations/{account}/reject', [RegistrationController::class, 'reject'])
            ->whereNumber('account')
            ->name('registrations.reject');
    });
});
