<?php

use App\Http\Controllers\MidtransWebhookController;
use App\Livewire\Account;
use App\Livewire\Cart;
use App\Livewire\CategoryDetail;
use App\Livewire\Checkout;
use App\Livewire\CheckoutFinish;
use App\Livewire\Home;
use App\Livewire\OrderDetail;
use App\Livewire\ProductDetail;
use App\Livewire\ProductList;
use App\Livewire\Sale;
use App\Livewire\OrderTracking;
use App\Http\Controllers\OrderLabelController;
use App\Http\Controllers\ShippingLabelController;
// use App\Services\CartService;
// use App\Services\MidtransService;
// use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Livewire\PrivacyPolicy;
use App\Livewire\TermsOfService;
use Illuminate\Support\Facades\Schedule;

// Route::group(['middleware' => 'guest'], function(){

//     Route::livewire('/register', 'auth.register')
//     ->layout('layouts.app')->name('auth.register');

// });


// Public routes
Route::get('/', Home::class)->name('home');
Route::get('/produk', ProductList::class)->name('products.index');
Route::get('/produk/{product:slug}', ProductDetail::class)->name('products.show');
Route::get('/kategori/{category:slug}', CategoryDetail::class)->name('categories.show');
Route::get('/sale', Sale::class)->name('sale');
Route::get('/akun', Account::class)->name('account');
Route::get('/keranjang', Cart::class)->name('cart');
Route::get('/kebijakan-privasi', PrivacyPolicy::class)->name('privacy');
Route::get('/syarat-ketentuan', TermsOfService::class)->name('terms');




// Auth + customer only
Route::middleware(['auth', 'customer'])->group(function () {

    Route::get('/checkout', Checkout::class)->name('checkout');
    Route::get('/checkout/finish', CheckoutFinish::class)->name('checkout.finish');
    Route::get('/pesanan/{order:order_code}', OrderDetail::class)->name('orders.show');
    Route::get('/pesanan/{order:order_code}/lacak', OrderTracking::class)->name('orders.track');

});

// Midtrans webhook 
Route::post('/midtrans/callback', [MidtransWebhookController::class, 'handle'])
    ->name('midtrans.callback');

Route::post('/logout', function () {
    Auth::logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');


Route::get('/cetak-label/{order:order_code}', OrderLabelController::class)
    ->middleware('signed')
    ->name('orders.label');

Route::get('/pesanan/{order:order_code}/cetak-resi', ShippingLabelController::class)
    ->middleware('signed')
    ->name('orders.shipping-label');

    Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();