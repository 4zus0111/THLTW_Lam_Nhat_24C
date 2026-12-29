<?php

use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Member\OrderController as MemberOrderController;
use App\Http\Controllers\Api\V1\Member\PasswordController;
use App\Http\Controllers\Api\V1\Member\ProfileController;
use Illuminate\Support\Facades\Route;

// No "active" middleware: a locked account must still be able to log out.
Route::post('/auth/logout', LogoutController::class)
    ->middleware('auth:sanctum')
    ->name('auth.logout');

Route::middleware(['auth:sanctum', 'active'])->prefix('me')->name('me.')->group(function (): void {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::put('/', [ProfileController::class, 'update'])->name('update');
    Route::post('/password/otp', [PasswordController::class, 'sendOtp'])
        ->middleware('throttle:otp-resend')
        ->name('password.otp');
    Route::put('/password', [PasswordController::class, 'update'])
        ->middleware('throttle:otp-verify')
        ->name('password.update');

    Route::get('/orders', [MemberOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{code}', [MemberOrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{code}/cancel', [MemberOrderController::class, 'cancel'])->name('orders.cancel');
});
