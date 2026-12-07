<?php

use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Trả thông tin người dùng đã xác thực qua Sanctum (dùng sau khi làm phần Auth)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// =========================================================================
// 1. PUBLIC API (NGƯỜI DÙNG)
// =========================================================================

// Danh mục sản phẩm
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

// Thương hiệu
Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
Route::get('/brands/{slug}', [BrandController::class, 'show']);

// Sản phẩm
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/id/{id}', [ProductController::class, 'showById'])->whereNumber('id');
Route::get('/products/{slug}', [ProductController::class, 'show']);

// =========================================================================
// 2. ADMIN API (QUẢN TRỊ - MỞ SẴN ĐỂ TEST POSTMAN KHÔNG CẦN TOKEN)
// =========================================================================
Route::prefix('admin')->group(function () {
    // Thùng rác & Xóa mềm Danh mục (đặt TRƯỚC apiResource)
    Route::get('categories/trash', [AdminCategoryController::class, 'trash']);
    Route::post('categories/{id}/restore', [AdminCategoryController::class, 'restore'])->whereNumber('id');
    Route::delete('categories/{id}/force-delete', [AdminCategoryController::class, 'forceDelete'])->whereNumber('id');

    // Thùng rác & Xóa mềm Sản phẩm (đặt TRƯỚC apiResource)
    Route::get('products/trash', [AdminProductController::class, 'trash']);
    Route::post('products/{id}/restore', [AdminProductController::class, 'restore'])->whereNumber('id');
    Route::delete('products/{id}/force-delete', [AdminProductController::class, 'forceDelete'])->whereNumber('id');

    // CRUD Danh mục, Thương hiệu, Sản phẩm
    Route::apiResource('categories', AdminCategoryController::class);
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