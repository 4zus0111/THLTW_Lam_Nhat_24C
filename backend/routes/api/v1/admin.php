<?php

use App\Http\Controllers\Api\V1\Admin\BrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    // ->middleware(['auth:sanctum', 'active', 'admin'])
    ->group(function (): void {
        Route::apiResource('brands', BrandController::class)->whereNumber('brand');
        Route::patch('/brands/{brand}/status', [BrandController::class, 'toggleStatus'])
            ->whereNumber('brand')
            ->name('brands.status');

        Route::apiResource('categories', CategoryController::class)->whereNumber('category');
        Route::patch('/categories/{category}/status', [CategoryController::class, 'toggleStatus'])
            ->whereNumber('category')
            ->name('categories.status');

        // Soft delete: trash, restore, permanent delete
        Route::get('/products/trashed', [ProductController::class, 'trashed'])
            ->name('products.trashed');
        Route::patch('/products/{id}/restore', [ProductController::class, 'restore'])
            ->whereNumber('id')
            ->name('products.restore');
        Route::delete('/products/{id}/force', [ProductController::class, 'forceDestroy'])
            ->whereNumber('id')
            ->name('products.force-destroy');

        Route::apiResource('products', ProductController::class)->whereNumber('product');
        Route::patch('/products/{product}/status', [ProductController::class, 'toggleStatus'])
            ->whereNumber('product')
            ->name('products.status');
    });
