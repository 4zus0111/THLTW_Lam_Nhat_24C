<?php

use App\Http\Controllers\Api\V1\Storefront\BrandController;
use App\Http\Controllers\Api\V1\Storefront\CategoryController;
use App\Http\Controllers\Api\V1\Storefront\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
    Route::get('/brands/{slug}', [BrandController::class, 'showBySlug']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
    Route::get('/categories/{slug}', [CategoryController::class, 'showBySlug']);

    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/id/{id}', [ProductController::class, 'showById'])->whereNumber('id');
    Route::get('/products/{slug}', [ProductController::class, 'showBySlug']);

    require __DIR__.'/api/v1/public.php';
    require __DIR__.'/api/v1/member.php';
    require __DIR__.'/api/v1/admin.php';
});
