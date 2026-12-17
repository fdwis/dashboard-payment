<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return Route::has('login') ? redirect()->route('login') : redirect('/login');
    }

    $keys = config('dashboard.session.keys', []);
    $fullLoginKey = $keys['full_login_at'] ?? 'auth.full_login_at';
    $mfaPendingKey = $keys['mfa_pending'] ?? 'auth.mfa_pending';

    if ($request->session()->has($mfaPendingKey) || ! $request->session()->has($fullLoginKey)) {
        return Route::has('mfa') ? redirect()->route('mfa') : redirect('/mfa');
    }

    $user = $request->user();

    if ($user->isInternal()) {
        return Route::has('admin.dashboard') ? redirect()->route('admin.dashboard') : redirect('/admin/dashboard');
    }

    if ($user->isExternal()) {
        return Route::has('portal.dashboard') ? redirect()->route('portal.dashboard') : redirect('/portal/dashboard');
    }

    abort(403);
})->name('home');
