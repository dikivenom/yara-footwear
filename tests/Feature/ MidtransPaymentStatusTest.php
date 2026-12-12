<?php

/**
 * Test logika status pembayaran Midtrans (bagian inti dari callback):
 * status transaksi Midtrans → status pesanan, stok, Payment, dan pengiriman Biteship.
 *
 * Callback HTTP asli tidak bisa diuji offline karena SDK Midtrans (new Notification())
 * selalu mengecek status ke server Midtrans. Jadi yang diuji di sini adalah method
 * updateOrderStatus() — tempat semua keputusan bisnisnya dibuat.
 *
 * Lokasi: tests/Feature/Midtrans/MidtransPaymentStatusTest.php
 * Jalankan: docker compose exec app php artisan test --filter=MidtransPaymentStatus
 */

use App\Jobs\CreateBiteshipShipment;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;

uses(RefreshDatabase::class);

beforeEach(function () {
    Bus::fake([CreateBiteshipShipment::class]);
});

/**
 * Pesanan pending berisi 2 pasang sendal. Stok awal 10, sudah dikurangi 2
 * saat checkout (sisa 8) — sama seperti yang dilakukan CheckoutService.
 */
function makePendingOrder(): Order
{
    $category = Category::create(['name' => 'Sandal', 'slug' => 'sandal-' . uniqid(), 'icon' => 'sandal.png']);

    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Sandal Yara Classic',
        'slug' => 'sandal-yara-' . uniqid(),
        'description' => 'Sandal nyaman',
        'thumbnail' => 'thumb.jpg',
        'price' => 150000,
    ]);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'color_id' => Color::create(['name' => 'Cream', 'hex_code' => '#F5F5DC'])->id,
        'size_id' => Size::create(['size' => '38'])->id,
        'stock' => 8,
    ]);

    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Budi Santoso',
        'phone' => '081234567890',
        'email' => 'budi@example.com',
        'address' => 'Jl. Merdeka No. 10',
        'city' => 'Bogor Tengah',
        'post_code' => '16121',
        'destination_area_id' => 'IDNP9IDNC74IDND6715IDZ16121',
        'courier' => 'jne',
        'shipping_service' => 'reg',
        'subtotal' => 300000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 310000,
        'status' => Order::STATUS_PENDING,
        'payment_status' => 'pending',
        'expires_at' => now()->addMinutes(30),
    ]);

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'price' => 150000,
        'quantity' => 2,
        'subtotal' => 300000,
    ]);

    return $order;
}

/** Jalankan updateOrderStatus() (protected) lewat subclass kecil khusus test. */
function applyMidtransStatus(Order $order, string $transactionStatus, ?string $fraudStatus = null): void
{
    $service = new class(app(CheckoutService::class)) extends MidtransService {
        public function apply(Order $order, string $status, ?string $fraud): void
        {
            $this->updateOrderStatus($order, $status, $fraud, [
                'transaction_id' => 'TRX-TEST-001',
                'payment_type' => 'qris',
            ]);
        }
    };

    $service->apply($order, $transactionStatus, $fraudStatus);
}

function stockOf(Order $order): int
{
    return ProductVariant::find($order->orderDetails()->first()->product_variant_id)->stock;
}

// ---------------------------------------------------------------------------
// Pembayaran berhasil
// ---------------------------------------------------------------------------

it('menandai pesanan dibayar dan membuat pengiriman saat settlement', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'settlement');

    expect($order->fresh())
        ->status->toBe(Order::STATUS_PAID)
        ->payment_status->toBe('paid')
        ->payment_type->toBe('qris')
        ->paid_at->not->toBeNull();

    expect(Payment::where('order_id', $order->id)->value('status'))->toBe('paid');

    Bus::assertDispatched(CreateBiteshipShipment::class, fn ($job) => $job->order->is($order));
});

it('menandai pesanan dibayar saat capture kartu kredit lolos fraud check', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'capture', 'accept');

    expect($order->fresh()->status)->toBe(Order::STATUS_PAID);
    Bus::assertDispatched(CreateBiteshipShipment::class);
});

it('tidak mengurangi stok lagi saat pembayaran berhasil', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'settlement');

    expect(stockOf($order))->toBe(8);
});

// ---------------------------------------------------------------------------
// Pembayaran belum selesai
// ---------------------------------------------------------------------------

it('membiarkan pesanan tetap pending dan tidak mengirim paket', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'pending');

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
    Bus::assertNotDispatched(CreateBiteshipShipment::class);
});

it('tidak mengirim paket kalau capture ditandai mencurigakan', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'capture', 'challenge');

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING);
    Bus::assertNotDispatched(CreateBiteshipShipment::class);
});

// ---------------------------------------------------------------------------
// Pembayaran gagal
// ---------------------------------------------------------------------------

it('mengembalikan stok dan menandai kedaluwarsa saat expire', function () {
    $order = makePendingOrder();

    applyMidtransStatus($order, 'expire');

    expect($order->fresh())
        ->status->toBe(Order::STATUS_EXPIRED)
        ->payment_status->toBe('expired');

    expect(stockOf($order))->toBe(10);
    Bus::assertNotDispatched(CreateBiteshipShipment::class);
});

it('mengembalikan stok dan membatalkan pesanan saat deny atau cancel', function (string $status) {
    $order = makePendingOrder();

    applyMidtransStatus($order, $status);

    expect($order->fresh())
        ->status->toBe(Order::STATUS_CANCELLED)
        ->payment_status->toBe('failed');

    expect(stockOf($order))->toBe(10);
    Bus::assertNotDispatched(CreateBiteshipShipment::class);
})->with(['deny', 'cancel']);