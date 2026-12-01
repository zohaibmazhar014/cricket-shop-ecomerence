<?php

use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductColourController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductSizeController;
use App\Http\Controllers\Admin\ProductWeightController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\ShippingMethodController as AdminShippingMethodController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InstagramFeedController;
use App\Http\Controllers\ProductBrowseController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShippingMethodController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    Route::post('/admin/login', [AuthController::class, 'adminLogin']);

    Route::middleware('auth.token')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::get('/shop/products', [ProductBrowseController::class, 'index']);
Route::get('/shop/products/{product}', [ProductBrowseController::class, 'show']);
Route::get('/blogs', [BlogController::class, 'index']);
Route::get('/instagram-feed', [InstagramFeedController::class, 'index']);
Route::get('/shipping-methods', [ShippingMethodController::class, 'index']);

Route::middleware('auth.token')->group(function () {
    Route::post('/checkout/orders', [CheckoutController::class, 'store']);
    Route::get('/profile/orders', [ProfileController::class, 'orders']);
    Route::get('/profile/orders/{order}', [ProfileController::class, 'order']);
    Route::put('/profile/settings', [ProfileController::class, 'update']);
});

Route::middleware(['auth.token', 'admin'])->prefix('admin')->group(function () {
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::put('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    Route::get('/roles', [RoleController::class, 'index']);
    Route::post('/roles', [RoleController::class, 'store']);
    Route::get('/roles/{role}', [RoleController::class, 'show']);
    Route::put('/roles/{role}', [RoleController::class, 'update']);
    Route::put('/roles/{role}/permissions', [RoleController::class, 'syncPermissions']);

    Route::get('/permissions', [PermissionController::class, 'index']);
    Route::post('/permissions', [PermissionController::class, 'store']);
    Route::get('/permissions/{permission}', [PermissionController::class, 'show']);
    Route::put('/permissions/{permission}', [PermissionController::class, 'update']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::put('/orders/{order}/status', [OrderController::class, 'updateStatus']);

    Route::apiResource('products', ProductController::class);
    Route::post('/products/{product}', [ProductController::class, 'update']);
    Route::apiResource('product-categories', ProductCategoryController::class);
    Route::post('/product-categories/{productCategory}', [ProductCategoryController::class, 'update']);
    Route::apiResource('product-colours', ProductColourController::class);
    Route::apiResource('product-sizes', ProductSizeController::class);
    Route::apiResource('product-weights', ProductWeightController::class);
    Route::apiResource('shipping-methods', AdminShippingMethodController::class);
    Route::apiResource('blogs', AdminBlogController::class);
    Route::post('/blogs/{blog}', [AdminBlogController::class, 'update']);
});
