<?php

use App\Http\Controllers\Admin\OrderPhotoController;
use App\Http\Controllers\Shop;
use Illuminate\Support\Facades\Route;

/*
| Storefront (ARCHITECTURE.md §9). Shop pages need no login; checkout and
| account pages use the "auth" middleware. The admin panel lives
| at /admin (AdminPanelProvider) and the rider app at /rider (RiderPanelProvider).
*/

Route::get('/', Shop\HomeController::class)->name('home');
Route::get('/category/{category:slug}', Shop\CategoryController::class)->name('category');
Route::get('/collection/{collection:slug}', Shop\CollectionController::class)->name('collection');
Route::get('/product/{product:slug}', Shop\ProductController::class)->name('product');
Route::get('/search', [Shop\SearchController::class, 'index'])->name('search');
Route::get('/search/suggest', [Shop\SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');

Route::view('/cart', 'shop.cart')->name('cart');
Route::get('/cart/photo/{personalization}/{index}', Shop\CartPhotoController::class)->whereNumber('index')->name('cart.photo');

Route::get('/track', Shop\TrackController::class)->name('track');

Route::get('/page/{page:slug}', [Shop\PageController::class, 'show'])->name('page');
Route::get('/faq', [Shop\PageController::class, 'faq'])->name('faq');
Route::get('/contact', [Shop\PageController::class, 'contact'])->name('contact');
Route::post('/contact', [Shop\PageController::class, 'sendContact'])->middleware('throttle:5,1')->name('contact.send');
Route::post('/newsletter', [Shop\PageController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter');

// ── Sign-up, login, password (ARCHITECTURE.md §7.1) ─────────────────
Route::middleware('guest:web')->group(function () {
    Route::get('/login', [Shop\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [Shop\AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [Shop\AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [Shop\AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/verify-otp', [Shop\AuthController::class, 'showVerify'])->name('verify');
    Route::post('/verify-otp', [Shop\AuthController::class, 'verify'])->middleware('throttle:20,1');
    Route::post('/verify-otp/resend', [Shop\AuthController::class, 'resend'])->middleware('throttle:6,1')->name('otp.resend');
    Route::get('/forgot-password', [Shop\AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [Shop\AuthController::class, 'forgot'])->middleware('throttle:10,1');
    Route::get('/reset-password', [Shop\AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [Shop\AuthController::class, 'reset'])->middleware('throttle:20,1');
});
Route::post('/logout', [Shop\AuthController::class, 'logout'])->middleware('auth:web')->name('logout');

// ── Checkout & payment (ARCHITECTURE.md §7.5) ────────────────────────
Route::middleware('auth:web')->group(function () {
    Route::view('/checkout', 'shop.checkout')->name('checkout');
    Route::get('/checkout/pay/{order:order_number}', [Shop\CheckoutController::class, 'pay'])->name('checkout.pay');
    Route::post('/checkout/pay/{order:order_number}/verify', [Shop\CheckoutController::class, 'verify'])->middleware('throttle:20,1')->name('checkout.verify');
    Route::post('/checkout/pay/{order:order_number}/demo', [Shop\CheckoutController::class, 'demoPay'])->name('checkout.demo');
    Route::get('/order/{order:order_number}/thank-you', [Shop\CheckoutController::class, 'thanks'])->name('order.thanks');
});
Route::post('/webhooks/razorpay', [Shop\CheckoutController::class, 'webhook'])->middleware('throttle:120,1')->name('webhooks.razorpay');

// Admin-only: stream a customer's private personalization photo.
Route::middleware('auth:admin')
    ->get('/admin/order-photos/{personalization}/{index}', OrderPhotoController::class)
    ->whereNumber('index')
    ->name('admin.order-photo');
