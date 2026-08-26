<?php

use App\Livewire\Account;
use App\Livewire\Cart;
use App\Livewire\CategoryDetail;
use App\Livewire\Checkout;
use App\Livewire\CheckoutFinish;
use App\Livewire\Home;
use App\Livewire\ProductDetail;
use App\Livewire\OrderDetail;
use App\Livewire\ProductList;
use App\Livewire\Sale;
use App\Services\CartService;
use App\Services\MidtransService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;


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

// Simpan guest cart ke session sementara (tidak butuh auth)
Route::post('/cart/save-session', function (Request $request) {
    $items = $request->input('items', []);
    session(['pending_guest_cart' => $items]);
    return response()->json(['status' => 'ok']);
})->name('cart.save-session');

// Auth + customer only
Route::middleware(['auth', 'customer'])->group(function () {

    Route::get('/checkout', Checkout::class)->name('checkout');
    Route::get('/checkout/finish', CheckoutFinish::class)->name('checkout.finish');
    Route::get('/pesanan/{order:order_code}', OrderDetail::class)
        ->name('orders.show');

    Route::post('/cart/sync', function (Request $request) {

        $items = $request->input('items', []);

        // Guest cart kosong
        if (empty($items)) {
            return response()->json([
                'status' => 'skip',
                'message' => 'Guest cart kosong',
            ]);
        }

        app(CartService::class)
            ->replaceWithLocalCart($items);

        return response()->json([
            'status' => 'ok',
            'count' => count($items),
        ]);

    })->name('cart.sync');

});

// Midtrans webhook — tanpa CSRF
Route::post('/webhook/midtrans', function (Request $request) {
    try {
        app(MidtransService::class)->handleCallback($request->all());
        return response()->json(['status' => 'ok']);
    } catch (\Exception $e) {
        return response()->json(['status' => 'error', 'message' => $e->getMessage()], 400);
    }
})->name('webhook.midtrans')->withoutMiddleware([VerifyCsrfToken::class]);


Route::post('/logout', function () {
    Auth::logout();

    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');
