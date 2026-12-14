<?php

use App\Http\Controllers\Api\V1\Admin\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    // ->middleware(['auth:sanctum', 'active', 'admin'])
    ->group(function (): void {
        Route::apiResource('products', ProductController::class)->whereNumber('product');
        Route::patch('/products/{product}/status', [ProductController::class, 'toggleStatus'])
            ->whereNumber('product')
            ->name('products.status');
    });
