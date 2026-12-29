<?php

use App\Http\Controllers\Api\V1\Auth\EmailVerificationController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RefreshController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Storefront\CartController;
use App\Http\Controllers\Api\V1\Storefront\OrderController;
use App\Http\Controllers\Api\V1\Storefront\PromotionController;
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

Route::middleware(['auth.optional', 'active'])->prefix('cart')->name('cart.')->group(function (): void {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::delete('/', [CartController::class, 'clear'])->name('clear');
    Route::post('/items', [CartController::class, 'store'])->name('items.store');
    Route::patch('/items/{productId}', [CartController::class, 'update'])
        ->where('productId', '[0-9]{1,18}')
        ->name('items.update');
    Route::delete('/items/{productId}', [CartController::class, 'destroy'])
        ->where('productId', '[0-9]{1,18}')
        ->name('items.destroy');
});

Route::post('/promotions/validate', [PromotionController::class, 'validateCode'])
    ->middleware(['auth.optional', 'active'])
    ->name('promotions.validate');

Route::prefix('orders')->name('orders.')->group(function (): void {
    Route::post('/', [OrderController::class, 'store'])
        ->middleware(['auth.optional', 'active', 'throttle:checkout'])
        ->name('store');
    Route::post('/lookup', [OrderController::class, 'lookup'])
        ->middleware('throttle:order-lookup')
        ->name('lookup');
});
