<?php

use App\Http\Controllers\Admin\OrderPrintController;
use App\Http\Controllers\StorefrontController;
use App\Http\Middleware\EnsureStoreCustomer;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/en')->name('home');

// Storefront: Blade pages, each one Livewire component. No JSON endpoints — every action is a Livewire call.
Route::get('/{locale}', [StorefrontController::class, 'shop'])->whereIn('locale', ['en', 'ar'])->name('storefront');
Route::get('/{locale}/checkout', [StorefrontController::class, 'checkout'])->whereIn('locale', ['en', 'ar'])
    ->middleware(EnsureStoreCustomer::class.':profile')->name('checkout');
Route::get('/{locale}/{screen}', [StorefrontController::class, 'signIn'])
    ->whereIn('locale', ['en', 'ar'])->whereIn('screen', ['login', 'register', 'verify'])->name('store.auth');
Route::middleware(EnsureStoreCustomer::class)->group(function (): void {
    Route::get('/{locale}/account', [StorefrontController::class, 'account'])->whereIn('locale', ['en', 'ar'])->name('account');
    Route::get('/{locale}/account/orders/{order}', [StorefrontController::class, 'order'])->whereIn('locale', ['en', 'ar'])->whereNumber('order')->name('account.order');
});

Route::middleware(['auth', SetAdminLocale::class])->group(function (): void {
    Route::get('/admin/orders/{order}/receipt', [OrderPrintController::class, 'receipt'])->middleware('signed')->name('order.receipt');
    Route::get('/admin/orders/{order}/thermal-receipt', [OrderPrintController::class, 'thermal'])->middleware('signed')->name('order.thermal-receipt');
    Route::get('/admin/orders/{order}/preparation', [OrderPrintController::class, 'preparation'])->name('order.preparation');
    Route::get('/admin/print/bulk-receipts', [OrderPrintController::class, 'bulk'])->name('orders.bulk-receipts');
});
