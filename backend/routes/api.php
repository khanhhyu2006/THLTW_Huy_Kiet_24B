<?php

use App\Http\Controllers\Api\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// =========================================================================
// XÁC THỰC (AUTH) & HỒ SƠ TÀI KHOẢN (PROFILE)
// =========================================================================
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/profile', [AuthController::class, 'me']);
    Route::match(['put', 'patch'], '/profile', [AuthController::class, 'updateProfile']);
    Route::post('/profile/password/send-otp', [AuthController::class, 'sendPasswordOtp']);
    Route::post('/profile/password/verify-otp', [AuthController::class, 'verifyPasswordOtp']);
    Route::match(['put', 'patch', 'post'], '/profile/password', [AuthController::class, 'changePassword']);
});

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/profile', [AuthController::class, 'me']);
        Route::match(['put', 'patch'], '/profile', [AuthController::class, 'updateProfile']);
        Route::post('/password/send-otp', [AuthController::class, 'sendPasswordOtp']);
        Route::post('/password/verify-otp', [AuthController::class, 'verifyPasswordOtp']);
        Route::post('/profile/password/send-otp', [AuthController::class, 'sendPasswordOtp']);
        Route::post('/profile/password/verify-otp', [AuthController::class, 'verifyPasswordOtp']);
        Route::match(['put', 'patch', 'post'], '/profile/password', [AuthController::class, 'changePassword']);
        Route::match(['put', 'patch', 'post'], '/change-password', [AuthController::class, 'changePassword']);
    });
});

// =========================================================================
// 1. PUBLIC API (NGƯỜI DÙNG)
// =========================================================================
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/id/{id}', [CategoryController::class, 'showById'])->whereNumber('id');
Route::get('/categories/{slug}', [CategoryController::class, 'show']);

Route::get('/brands', [BrandController::class, 'index']);
Route::get('/brands/id/{id}', [BrandController::class, 'showById'])->whereNumber('id');
Route::get('/brands/{slug}', [BrandController::class, 'show']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/id/{id}', [ProductController::class, 'showById'])->whereNumber('id');
Route::get('/products/{slug}', [ProductController::class, 'show']);

// =========================================================================
// GIỎ HÀNG (CART - NGƯỜI DÙNG ĐÃ ĐĂNG NHẬP)
// =========================================================================
Route::middleware('auth:sanctum')->prefix('cart')->group(function () {
    Route::get('/', [CartController::class, 'index']);
    Route::post('/items', [CartController::class, 'addItem']);
    Route::match(['put', 'patch'], '/items/{cartItem}', [CartController::class, 'updateItem'])
        ->whereNumber('cartItem');
    Route::delete('/items/{cartItem}', [CartController::class, 'removeItem'])
        ->whereNumber('cartItem');
    Route::delete('/', [CartController::class, 'clear']);
});

// =========================================================================
// 2. ADMIN API (QUẢN TRỊ)
// =========================================================================
Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    // Thùng rác & Xóa mềm Danh mục (đặt TRƯỚC apiResource)
    Route::get('categories/trash', [AdminCategoryController::class, 'trash']);
    Route::get('categories/trashed', [AdminCategoryController::class, 'trash']);
    Route::match(['delete', 'patch', 'post'], 'categories/{category}/soft-delete', [AdminCategoryController::class, 'softDelete'])
        ->whereNumber('category');
    Route::match(['post', 'patch'], 'categories/{id}/restore', [AdminCategoryController::class, 'restore'])
        ->whereNumber('id');
    Route::delete('categories/{id}/force', [AdminCategoryController::class, 'destroy'])
        ->whereNumber('id');
    Route::delete('categories/{id}/force-delete', [AdminCategoryController::class, 'destroy'])
        ->whereNumber('id');

    // Thùng rác & Xóa mềm Thương hiệu (đặt TRƯỚC apiResource)
    Route::get('brands/trash', [AdminBrandController::class, 'trash']);
    Route::get('brands/trashed', [AdminBrandController::class, 'trash']);
    Route::match(['delete', 'patch', 'post'], 'brands/{brand}/soft-delete', [AdminBrandController::class, 'softDelete'])
        ->whereNumber('brand');
    Route::match(['post', 'patch'], 'brands/{id}/restore', [AdminBrandController::class, 'restore'])
        ->whereNumber('id');
    Route::delete('brands/{id}/force', [AdminBrandController::class, 'destroy'])
        ->whereNumber('id');
    Route::delete('brands/{id}/force-delete', [AdminBrandController::class, 'destroy'])
        ->whereNumber('id');

    // Thùng rác & Xóa mềm Sản phẩm (đặt TRƯỚC apiResource)
    Route::get('products/trashed', [AdminProductController::class, 'trashed']);
    Route::get('products/trashed/{product}', [AdminProductController::class, 'showTrashed'])
        ->whereNumber('product')
        ->withTrashed();
    Route::get('products/trash', [AdminProductController::class, 'trashed']);
    Route::get('products/trash/{product}', [AdminProductController::class, 'showTrashed'])
        ->whereNumber('product')
        ->withTrashed();
    Route::match(['delete', 'patch', 'post'], 'products/{product}/soft-delete', [AdminProductController::class, 'destroy'])
        ->whereNumber('product');
    Route::match(['post', 'patch'], 'products/{product}/restore', [AdminProductController::class, 'restore'])
        ->whereNumber('product')
        ->withTrashed();
    Route::delete('products/{product}/force', [AdminProductController::class, 'forceDelete'])
        ->whereNumber('product')
        ->withTrashed();
    Route::delete('products/{product}/force-delete', [AdminProductController::class, 'forceDelete'])
        ->whereNumber('product')
        ->withTrashed();

    // CRUD chính
    Route::apiResource('categories', AdminCategoryController::class);
    Route::apiResource('brands', AdminBrandController::class);
    Route::apiResource('products', AdminProductController::class);
});
