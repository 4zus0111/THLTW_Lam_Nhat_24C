<?php

use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/register', RegisterController::class)
        ->middleware('throttle:register')
        ->name('register');
    Route::post('/login', LoginController::class)
        ->middleware(['stateful', 'throttle:login'])
        ->name('login');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware(['stateful', 'throttle:otp-verify'])
        ->name('email.verify');
    Route::post('/email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:otp-resend')
        ->name('email.resend');
});
