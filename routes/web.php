<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/collections', [StorefrontController::class, 'collection'])->name('collection.index');
Route::get('/produit/{product:slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/commande/{reference}', [StorefrontController::class, 'orderConfirmation'])->name('order.confirmation');
Route::get('/suivi', [StorefrontController::class, 'tracking'])->name('tracking');
Route::get('/lang/{locale}', [StorefrontController::class, 'setLocale'])->name('locale.switch');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');

// Storefront AJAX / Cart / COD Checkout endpoints
Route::prefix('api/store')->group(function () {
    Route::get('/search', [StorefrontController::class, 'searchApi'])->name('store.search');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/promo', [CartController::class, 'applyPromo'])->name('cart.promo');
    Route::get('/shipping-estimate', [CartController::class, 'shippingEstimate'])->name('store.shipping');
    Route::post('/track', [CartController::class, 'trackEvent'])->name('store.track');
    Route::post('/checkout/cod', [CartController::class, 'placeCodOrder'])->name('checkout.cod');
});
