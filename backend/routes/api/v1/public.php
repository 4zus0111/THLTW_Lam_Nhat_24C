<?php

use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RefreshController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('/register', RegisterController::class)
        ->middleware('throttle:register')
        ->name('register');
    Route::post('/login', LoginController::class)
        ->middleware('throttle:login')
        ->name('login');
    // Authenticated by the refresh cookie, so it must work with an expired access token.
    Route::post('/refresh', RefreshController::class)
        ->middleware('throttle:token-refresh')
        ->name('refresh');
    Route::post('/email/verify', [EmailVerificationController::class, 'verify'])
        ->middleware('throttle:otp-verify')
        ->name('email.verify');
    Route::post('/email/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:otp-resend')
        ->name('email.resend');
});
