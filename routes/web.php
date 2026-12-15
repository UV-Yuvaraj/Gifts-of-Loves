<?php

use App\Http\Controllers\Admin\OrderPhotoController;
use Illuminate\Support\Facades\Route;

/*
| Storefront routes (home, category, product, cart, checkout, account…) are
| added in the next phase, see ARCHITECTURE.md §9. The admin panel lives at
| /admin and is registered by App\Providers\Filament\AdminPanelProvider.
*/

Route::view('/', 'welcome')->name('home');

// Admin-only: stream a customer's private personalization photo.
Route::middleware('auth:admin')
    ->get('/admin/order-photos/{personalization}/{index}', OrderPhotoController::class)
    ->whereNumber('index')
    ->name('admin.order-photo');
