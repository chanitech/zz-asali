<?php

use App\Http\Controllers\Account\AddressController;
use App\Http\Controllers\Account\DashboardController;
use App\Http\Controllers\Account\OrderCancellationController;
use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ReorderController;
use App\Http\Controllers\Account\ReviewController;
use App\Http\Controllers\FakePaymentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OrderConfirmationController;
use App\Http\Controllers\OrderPaymentController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WishlistController;
use App\Livewire\CartPage;
use App\Livewire\Checkout;
use App\Livewire\Shop\ProductIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/lang/{locale}', LocaleController::class)->name('locale.switch');
Route::get('/shop', ProductIndex::class)->name('shop.index');
Route::get('/category/{category:slug}', ProductIndex::class)->name('categories.show');
Route::get('/products/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/pages/{page:slug}', [PageController::class, 'show'])->name('pages.show');
Route::get('/cart', CartPage::class)->name('cart.index');
Route::get('/checkout', Checkout::class)->name('checkout.create');
Route::get('/order/{order:public_token}', [OrderConfirmationController::class, 'show'])->name('orders.confirmation');
Route::get('/order/{order:public_token}/invoice', InvoiceController::class)->name('orders.invoice');
Route::post('/order/{order:public_token}/payments', [OrderPaymentController::class, 'store'])->middleware('throttle:10,1')->name('orders.payments.store');

Route::post('/webhooks/{gateway}', WebhookController::class)->middleware('throttle:120,1')->name('webhooks.handle');

// The fake provider's checkout page; it 404s wherever the fake gateway is unavailable.
Route::get('/pay/fake/{reference}', [FakePaymentController::class, 'show'])->name('payments.fake.show');
Route::post('/pay/fake/{reference}', [FakePaymentController::class, 'complete'])->name('payments.fake.complete');

Route::middleware('auth')->group(function () {
    Route::prefix('account')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('/orders', [OrderController::class, 'index'])->name('account.orders.index');
        Route::get('/orders/{order:number}', [OrderController::class, 'show'])->middleware('can:view,order')->name('account.orders.show');
        Route::get('/orders/{order:number}/invoice', InvoiceController::class)->middleware('can:view,order')->name('account.orders.invoice');
        Route::post('/orders/{order:number}/reorder', ReorderController::class)->middleware('can:view,order')->name('account.orders.reorder');
        Route::post('/orders/{order:number}/cancellation', [OrderCancellationController::class, 'store'])->middleware('can:cancel,order')->name('account.orders.cancellation.store');

        Route::resource('addresses', AddressController::class)->except('show')->names('account.addresses');

        Route::get('/wishlist', [WishlistController::class, 'index'])->name('account.wishlist.index');
        Route::get('/reviews', [ReviewController::class, 'index'])->name('account.reviews.index');
    });

    Route::post('/wishlist/{product:slug}', [WishlistController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{product:slug}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

    Route::get('/products/{product:slug}/reviews/create', [ProductReviewController::class, 'create'])->name('products.reviews.create');
    Route::post('/products/{product:slug}/reviews', [ProductReviewController::class, 'store'])->middleware('throttle:5,60')->name('products.reviews.store');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
