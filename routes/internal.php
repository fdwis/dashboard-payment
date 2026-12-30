<?php

use App\Http\Controllers\Internal\SandboxHandoffController;
use App\Http\Controllers\Internal\SandboxSsoEventController;
use Illuminate\Support\Facades\Route;

Route::post('/handoff/prepare', [SandboxHandoffController::class, 'prepare'])
    ->name('handoff.prepare');

Route::post('/events', [SandboxSsoEventController::class, 'handle'])
    ->name('events');
