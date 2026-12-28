<?php

use App\Http\Controllers\Api\V1\Auth\LogoutController;
use Illuminate\Support\Facades\Route;

// No "active" middleware: a locked account must still be able to log out.
Route::post('/auth/logout', LogoutController::class)
    ->middleware(['stateful', 'auth:sanctum'])
    ->name('auth.logout');
