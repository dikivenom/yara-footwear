<?php

use App\Livewire\Checkout;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\CartService;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

// Skenario S18: halaman checkout di-refresh saat/sesudah popup Midtrans.
uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function refreshVariant(): ProductVariant
{
    $category = Category::create(['name' => 'Sandal', 'slug' => 'sandal-' . uniqid(), 'icon' => 'sandal.png']);
    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Eloise Flats',
        'slug' => 'eloise-' . uniqid(),
        'description' => 'Sandal nyaman',
        'thumbnail' => 'thumb.jpg',
        'price' => 195000,
    ]);

    return ProductVariant::create([
        'product_id' => $product->id,
        'color_id' => Color::create(['name' => 'Black-' . uniqid(), 'hex_code' => '#000000'])->id,
        'size_id' => Size::create(['size' => (string) random_int(100, 999)])->id,
        'stock' => 5,
    ]);
}

function refreshOrder(int $userId, ProductVariant $variant, array $overrides = []): Order
{
    $order = Order::create(array_merge([
        'user_id' => $userId,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Diki',
        'phone' => '083806337900',
        'email' => 'diki@example.com',
        'address' => 'Jl. Selang No.14 Bogor',
        'city' => 'Bogor',
        'post_code' => '16128',
        'destination_area_id' => 'AREA-1',
        'courier' => 'jne',
        'shipping_service' => 'reg',
        'subtotal' => 195000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 205000,
        'status' => Order::STATUS_PENDING,
        'payment_status' => 'pending',
        'expires_at' => now()->addMinutes(30),
    ], $overrides));

    $order->orderDetails()->create([
        'product_id' => $variant->product_id,
        'product_variant_id' => $variant->id,
        'price' => 195000,
        'quantity' => 1,
        'subtotal' => 195000,
    ]);

    return $order;
}

function addToCartForRefresh(ProductVariant $variant): void
{
    app(CartService::class)->startCartCheckout();
    app(CartService::class)->addItem($variant->id, 1);
}

/** Isi komponen seperti pelanggan yang akan klik Bayar lagi, lalu panggil findReusableOrder(). */
function findReusable(string $courier, int $cost): ?Order
{
    $component = Livewire::test(Checkout::class)->instance();
    $component->name = 'Diki';
    $component->phone = '083806337900';
    $component->address = 'Jl. Selang No.14 Bogor';
    $component->postCode = '16128';
    $component->cityId = 'AREA-1';
    $component->courier = $courier;
    $component->selectedService = 'reg';
    $component->selectedShipping = $cost;

    return (new ReflectionMethod($component, 'findReusableOrder'))->invoke($component, 0);
}

it('mengarahkan ke detail pesanan kalau pesanan terakhir sudah dibayar', function () {
    $order = refreshOrder($this->user->id, refreshVariant(), [
        'status' => Order::STATUS_PROCESSING,
        'payment_status' => 'paid',
    ]);
    session(['checkout_pending_order_id' => $order->id]);

    Livewire::test(Checkout::class)->assertRedirect(route('orders.show', $order->order_code));

    expect(session('checkout_pending_order_id'))->toBeNull();
});

it('tidak mengarahkan kalau keranjang sudah berisi barang lain', function () {
    $order = refreshOrder($this->user->id, refreshVariant(), ['payment_status' => 'paid', 'status' => Order::STATUS_PAID]);
    session(['checkout_pending_order_id' => $order->id]);
    addToCartForRefresh(refreshVariant());

    Livewire::test(Checkout::class)->assertNoRedirect();
});

it('memulihkan nama, telepon, dan alamat setelah refresh', function () {
    addToCartForRefresh(refreshVariant());
    session(['checkout_draft' => [
        'name' => 'Diki',
        'phone' => '083806337900',
        'address' => 'Jl. Selang No.14 Bogor',
    ]]);

    Livewire::test(Checkout::class)
        ->assertSet('name', 'Diki')
        ->assertSet('phone', '083806337900')
        ->assertSet('address', 'Jl. Selang No.14 Bogor');
});

it('memakai pesanan yang sama kalau tidak ada yang berubah', function () {
    $variant = refreshVariant();
    $order = refreshOrder($this->user->id, $variant);
    addToCartForRefresh($variant);
    session(['checkout_pending_order_id' => $order->id]);
    $this->mock(MidtransService::class)->shouldNotReceive('cancelTransaction');

    expect(findReusable('jne', 10000)?->id)->toBe($order->id);
});

it('membatalkan pesanan lama dan mengembalikan stok kalau kurir diganti', function () {
    $variant = refreshVariant();
    $order = refreshOrder($this->user->id, $variant);
    addToCartForRefresh($variant);
    session(['checkout_pending_order_id' => $order->id]);
    $this->mock(MidtransService::class)->shouldReceive('cancelTransaction')->once();

    expect(findReusable('jnt', 18000))->toBeNull()
        ->and($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->fresh()->payment_status)->toBe('failed')
        ->and($variant->fresh()->stock)->toBe(6);
});

it('tidak membuat pesanan baru kalau transaksi lama mungkin sudah dibayar', function () {
    $variant = refreshVariant();
    $order = refreshOrder($this->user->id, $variant);
    addToCartForRefresh($variant);
    session(['checkout_pending_order_id' => $order->id]);
    $this->mock(MidtransService::class)->shouldReceive('cancelTransaction')->andThrow(new Exception('settled'));

    expect(fn () => findReusable('jnt', 18000))->toThrow(Exception::class, 'mungkin sudah dibayar');

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING)
        ->and($variant->fresh()->stock)->toBe(5);
});

it('tidak mengarahkan kalau pelanggan membeli barang yang sama lagi', function () {
    $variant = refreshVariant();
    $order = refreshOrder($this->user->id, $variant, [
        'status' => Order::STATUS_PROCESSING,
        'payment_status' => 'paid',
    ]);
    session(['checkout_pending_order_id' => $order->id]);

    addToCartForRefresh($variant);

    Livewire::test(Checkout::class)->assertNoRedirect();
});