<?php

use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Trả thông tin người dùng đã xác thực qua Sanctum.
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('admin')->group(function () {
    Route::apiResource('categories', CategoryController::class);
});
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
Route::get('/brands/{slug}', [BrandController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/id/{id}', [ProductController::class, 'showById'])->whereNumber('id');
Route::get('/products/{slug}', [ProductController::class, 'show']);

// ----- QUẢN TRỊ -----
Route::prefix('admin')->group(function () {
    Route::apiResource('brands', AdminBrandController::class);

    Route::get('products/trashed', [AdminProductController::class, 'trashed']);
    Route::match(['post', 'patch'], 'products/{product}/restore', [AdminProductController::class, 'restore'])
        ->whereNumber('product')
        ->withTrashed();
    Route::delete('products/{product}/force', [AdminProductController::class, 'forceDelete'])
        ->whereNumber('product')
        ->withTrashed();
    Route::apiResource('products', AdminProductController::class);
});
