<?php

use App\Http\Controllers\Admin\AdminPushController;
use App\Http\Controllers\Admin\OrderDocumentController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\PilotageSyncController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\WhatsAppWebhookController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/collections', [StorefrontController::class, 'collection'])->name('collection.index');
Route::get('/produit/{product:slug}', [StorefrontController::class, 'product'])->name('product.show');
Route::get('/commande/{reference}', [StorefrontController::class, 'orderConfirmation'])->name('order.confirmation');
Route::get('/suivi', [StorefrontController::class, 'tracking'])->name('tracking');
Route::get('/politique-confidentialite', [StorefrontController::class, 'legal'])->defaults('pageKey', 'privacy')->name('legal.privacy');
Route::get('/livraison-et-retours', [StorefrontController::class, 'legal'])->defaults('pageKey', 'shipping')->name('legal.shipping');
Route::get('/conditions-generales', [StorefrontController::class, 'legal'])->defaults('pageKey', 'terms')->name('legal.terms');
Route::get('/mentions-legales', [StorefrontController::class, 'legal'])->defaults('pageKey', 'imprint')->name('legal.imprint');
Route::get('/lang/{locale}', [StorefrontController::class, 'setLocale'])->name('locale.switch');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');

// Storefront AJAX / Cart / COD Checkout endpoints (no IP throttle to prevent shared-IP 429 Too Many Attempts)
Route::prefix('api/store')->group(function () {
    Route::get('/csrf', [CartController::class, 'csrfToken'])->name('store.csrf');
    Route::get('/search', [StorefrontController::class, 'searchApi'])->name('store.search');
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
    Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/promo', [CartController::class, 'applyPromo'])->name('cart.promo');
    Route::get('/shipping-estimate', [CartController::class, 'shippingEstimate'])->name('store.shipping');
    Route::post('/track', [CartController::class, 'trackEvent'])->name('store.track');
    Route::post('/checkout/draft', [CartController::class, 'saveCheckoutDraft'])->name('checkout.draft');
    Route::post('/checkout/cod', [CartController::class, 'placeCodOrder'])->name('checkout.cod');
    Route::post('/products/{product:slug}/reviews', [StorefrontController::class, 'storeReview'])
        ->name('store.reviews.store');
});

// Protected Admin Document & Print Center Routes (A4, A5, 100x150mm Thermal Labels, Manifest)
Route::prefix('admin/print')->middleware(['auth'])->group(function () {
    Route::get('/order/{order}/{type}', [OrderDocumentController::class, 'single'])->name('admin.print.order');
    Route::get('/bulk', [OrderDocumentController::class, 'bulk'])->name('admin.print.bulk');
});

// Protected Admin PWA Web Push Notification Endpoints
Route::prefix('admin/push')->middleware(['auth'])->group(function () {
    Route::get('/status', [AdminPushController::class, 'status'])->name('admin.push.status');
    Route::post('/subscribe', [AdminPushController::class, 'subscribe'])->name('admin.push.subscribe');
    Route::post('/unsubscribe', [AdminPushController::class, 'unsubscribe'])->name('admin.push.unsubscribe');
    Route::post('/test', [AdminPushController::class, 'test'])->name('admin.push.test');
});

// Isolated Read-Only API for ADRIN PILOTAGE unidirectional sync (Bearer token protected)
Route::get('/api/pilotage/orders', [PilotageSyncController::class, 'orders'])
    ->name('api.pilotage.orders');

// Official Meta WhatsApp Cloud API Webhook (Verification + Inbound Auto-Confirmation)
Route::get('/api/whatsapp/webhook', [WhatsAppWebhookController::class, 'verify'])
    ->name('api.whatsapp.webhook.verify');
Route::post('/api/whatsapp/webhook', [WhatsAppWebhookController::class, 'handle'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('api.whatsapp.webhook.handle');
