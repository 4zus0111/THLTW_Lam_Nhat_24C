<?php

use App\Http\Controllers\Api\V1\Storefront\BrandController;
use App\Http\Controllers\Api\V1\Storefront\CategoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/brands', [BrandController::class, 'index']);
    Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
    Route::get('/brands/{slug}', [BrandController::class, 'showBySlug']);

    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
    Route::get('/categories/{slug}', [CategoryController::class, 'showBySlug']);
});
