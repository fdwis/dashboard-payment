<?php

use App\Http\Controllers\Auth\AccountSecurityController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SandboxHandoffController;
use App\Http\Middleware\EnsureSandboxPasswordChangeAllowed;
use Illuminate\Support\Facades\Route;

Route::middleware('sandbox.handoff')->group(function () {
    Route::post('/auth/handoff', [SandboxHandoffController::class, 'exchange'])
        ->name('handoff.exchange');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.attempt');

    Route::get('/password/reset', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/password/email', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/password/reset/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/password/reset', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware(['auth', 'session.not-expired'])->group(function () {
    Route::get('/mfa', [MfaController::class, 'show'])->name('mfa');
    Route::post('/mfa/verify', [MfaController::class, 'verify'])->name('mfa.verify');
    Route::post('/mfa/resend', [MfaController::class, 'resend'])->name('mfa.resend');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])->name('verification.send');

    Route::post('/logout', LogoutController::class)->name('logout');
});

Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

Route::get('/account/email/verify/{token}', [AccountSecurityController::class, 'verifyEmailChange'])
    ->name('account.email.verify');

Route::middleware(['session.not-expired', 'auth.full'])->group(function () {
    Route::get('/account/security', [AccountSecurityController::class, 'show'])->name('account.security');
    Route::put('/account/password', [AccountSecurityController::class, 'updatePassword'])
        ->middleware(EnsureSandboxPasswordChangeAllowed::class)
        ->name('account.password.update');
    Route::put('/account/email', [AccountSecurityController::class, 'updateEmail'])->name('account.email.update');
});
