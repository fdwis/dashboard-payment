<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return Route::has('login') ? redirect()->route('login') : redirect('/login');
    }

    $user = $request->user();

    if (! $user->isActive() || ! $user->hasValidRoleConfiguration()) {
        abort(403);
    }

    if ($user->email_verified_at === null) {
        return Route::has('verification.notice')
            ? redirect()->route('verification.notice')
            : redirect('/email/verify');
    }

    $keys = config('dashboard.session.keys', []);
    $fullLoginKey = $keys['full_login_at'] ?? 'auth.full_login_at';
    $mfaPendingKey = $keys['mfa_pending'] ?? 'auth.mfa_pending';

    if ($request->session()->has($mfaPendingKey) || ! $request->session()->has($fullLoginKey)) {
        return Route::has('mfa') ? redirect()->route('mfa') : redirect('/mfa');
    }

    if ($user->isInternal()) {
        return Route::has('admin.dashboard') ? redirect()->route('admin.dashboard') : redirect('/admin/dashboard');
    }

    if ($user->isExternal()) {
        return Route::has('portal.dashboard') ? redirect()->route('portal.dashboard') : redirect('/portal/dashboard');
    }

    abort(403);
})->name('home');
