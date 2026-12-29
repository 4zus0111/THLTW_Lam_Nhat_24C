<?php

use App\Http\Controllers\Api\V1\Admin\BrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController;
use App\Http\Controllers\Api\V1\Admin\ProductController;
use App\Http\Controllers\Api\V1\Admin\PromotionController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth:sanctum', 'active', 'admin'])
    ->group(function (): void {
        // Soft delete: trash, restore, permanent delete
        Route::get('/brands/trashed', [BrandController::class, 'trashed'])
            ->name('brands.trashed');
        Route::patch('/brands/{id}/restore', [BrandController::class, 'restore'])
            ->whereNumber('id')
            ->name('brands.restore');
        Route::delete('/brands/{id}/force', [BrandController::class, 'forceDestroy'])
            ->whereNumber('id')
            ->name('brands.force-destroy');

        Route::apiResource('brands', BrandController::class)->whereNumber('brand');
        Route::patch('/brands/{brand}/status', [BrandController::class, 'toggleStatus'])
            ->whereNumber('brand')
            ->name('brands.status');

        Route::get('/categories/trashed', [CategoryController::class, 'trashed'])
            ->name('categories.trashed');
        Route::patch('/categories/{id}/restore', [CategoryController::class, 'restore'])
            ->whereNumber('id')
            ->name('categories.restore');
        Route::delete('/categories/{id}/force', [CategoryController::class, 'forceDestroy'])
            ->whereNumber('id')
            ->name('categories.force-destroy');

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

        Route::apiResource('promotions', PromotionController::class)->whereNumber('promotion');
        Route::patch('/promotions/{promotion}/status', [PromotionController::class, 'toggleStatus'])
            ->whereNumber('promotion')
            ->name('promotions.status');
    });
