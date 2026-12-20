<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CartController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CouponController;
use App\Http\Controllers\Api\Me\AddressController;
use App\Http\Controllers\Api\Me\OrderController as MeOrderController;
use App\Http\Controllers\Api\Me\WishlistController;
use App\Http\Controllers\Api\NewsletterController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\Webhooks\MoyasarController;
use App\Http\Controllers\Api\Webhooks\StripeController;
use App\Http\Controllers\Api\Webhooks\TabbyController;
use App\Http\Controllers\Api\Webhooks\TamaraController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    // Catalog & storefront
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/products', [ProductController::class, 'index']);
    Route::get('/products/{slug}', [ProductController::class, 'show']);
    Route::get('/products/{slug}/reviews', [ProductController::class, 'reviews']);
    Route::get('/reviews', [ReviewController::class, 'index']);

    // Storefront settings & config
    Route::get('/settings', [SettingsController::class, 'settings']);
    Route::get('/menu', [SettingsController::class, 'menu']);
    Route::get('/banners', [SettingsController::class, 'banners']);
    Route::get('/reels', [SettingsController::class, 'reels']);
    Route::get('/colors', [SettingsController::class, 'colors']);
    Route::get('/sizes', [SettingsController::class, 'sizes']);
    Route::get('/shipping/cities', [SettingsController::class, 'cities']);

    // Cart, orders & newsletter
    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);
    Route::post('/cart/quote', [CartController::class, 'quote']);
    Route::get('/promotions', PromotionController::class);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders/{number}/status', [OrderController::class, 'status']);
    Route::post('/orders/{number}/pay', [OrderController::class, 'pay']);
    Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1');

    // Auth
    Route::prefix('auth')->group(function () {
        Route::post('/register', [AuthController::class, 'register']);
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('/otp/send', [AuthController::class, 'sendOtp'])->middleware('throttle:5,1');
        Route::post('/otp/verify', [AuthController::class, 'verifyOtp'])->middleware('throttle:5,1');

        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
        });
    });

    // Authenticated customer endpoints
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);

        Route::get('/me/orders', [MeOrderController::class, 'index']);
        Route::get('/me/orders/{number}', [MeOrderController::class, 'show']);

        Route::get('/me/wishlist', [WishlistController::class, 'index']);
        Route::post('/me/wishlist', [WishlistController::class, 'store']);
        Route::delete('/me/wishlist/{product}', [WishlistController::class, 'destroy']);

        Route::apiResource('/me/addresses', AddressController::class)->except(['show']);
    });
});

// Payment webhooks (unthrottled / gateway callbacks)
Route::prefix('webhooks')->group(function () {
    Route::post('/moyasar', MoyasarController::class);
    Route::post('/tabby', TabbyController::class);
    Route::post('/tamara', TamaraController::class);
    Route::post('/stripe', StripeController::class);
});
