<?php

use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Aliziodev\Biteship\Http\MockBiteshipClient;
use Aliziodev\Biteship\Models\BiteshipOrder;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\OrderCancellationService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->app->bind(BiteshipClientInterface::class, MockBiteshipClient::class);
});

function createOrderForCancellation(array $orderOverrides = [], ?string $biteshipStatus = null): array
{
    $category = Category::create(['name' => 'Sandal', 'slug' => 'sandal-' . uniqid(), 'icon' => 'sandal.png']);
    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Hana Mules',
        'slug' => 'hana-' . uniqid(),
        'description' => 'Sandal nyaman',
        'thumbnail' => 'thumb.jpg',
        'price' => 150000,
    ]);
    $color = Color::create(['name' => 'Cream', 'hex_code' => '#F5F5DC']);
    $size = Size::create(['size' => '38']);
    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'color_id' => $color->id,
        'size_id' => $size->id,
        'stock' => 5,
    ]);

    $order = Order::create(array_merge([
        'user_id' => User::factory()->create()->id,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Budi',
        'phone' => '081234567890',
        'email' => 'budi@example.com',
        'address' => 'Jl. Merdeka No. 1',
        'city' => 'Bogor Tengah',
        'post_code' => '16121',
        'courier' => 'jne',
        'shipping_service' => 'reg',
        'subtotal' => 150000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 160000,
        'status' => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ], $orderOverrides));

    OrderDetail::create([
        'order_id' => $order->id,
        'product_id' => $product->id,
        'product_variant_id' => $variant->id,
        'price' => 150000,
        'quantity' => 2,
        'subtotal' => 300000,
    ]);

    if ($biteshipStatus !== null) {
        $order->biteshipOrder()->create([
            'biteship_order_id' => 'BSH-' . uniqid(),
            'biteship_status' => $biteshipStatus,
            'courier_company' => 'jne',
            'courier_type' => 'reg',
        ]);
    }

    return [$order->fresh(['biteshipOrder', 'orderDetails.productVariant']), $variant];
}

it('menolak pembatalan jika status order sudah final', function (string $status) {
    [$order] = createOrderForCancellation(['status' => $status]);

    expect(fn () => app(OrderCancellationService::class)->cancelByAdmin($order, 'Stok habis'))
        ->toThrow(RuntimeException::class, 'Pesanan dengan status saat ini tidak dapat dibatalkan.');
})->with([
    Order::STATUS_CANCELLED,
    Order::STATUS_EXPIRED,
    Order::STATUS_COMPLETED,
]);

it('menolak pembatalan jika paket Biteship sudah dijemput atau dalam pengiriman', function () {
    // Status pesanan masih boleh dibatalkan, tapi paketnya sudah di tangan kurir.
    [$order] = createOrderForCancellation(['status' => Order::STATUS_PROCESSING], 'dropping_off');

    expect(fn () => app(OrderCancellationService::class)->cancelByAdmin($order, 'Batal'))
        ->toThrow(RuntimeException::class, 'tidak bisa dibatalkan lewat sistem');
});

it('menolak pembatalan pesanan berstatus shipped', function () {
    [$order] = createOrderForCancellation(['status' => Order::STATUS_SHIPPED], 'dropping_off');

    expect(fn () => app(OrderCancellationService::class)->cancelByAdmin($order, 'Batal'))
        ->toThrow(RuntimeException::class, 'tidak dapat dibatalkan');
});


it('membatalkan order Biteship, mengembalikan stok, dan mencatat refund pending', function () {
    // Pesanan lunas 2 pcs, resi sudah terbit, paket belum dijemput. Stok awal varian 5.
    [$order, $variant] = createOrderForCancellation(['status' => Order::STATUS_PROCESSING], 'confirmed');

    app(OrderCancellationService::class)->cancelByAdmin(
        order: $order,
        reason: 'Permintaan pembatalan dari pelanggan',
        restoreStock: true,
        attemptMidtransRefund: false, // tanpa panggilan ke Midtrans: refund ditandai manual
        biteshipReasonCode: 'change_courier',
    );

    $order = $order->fresh(['biteshipOrder']);

    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->cancelled_by)->toBe('admin')
        ->and($order->cancellation_reason)->toBe('Permintaan pembatalan dari pelanggan')
        ->and($order->refund_status)->toBe('pending')
        ->and($order->shipping_status)->toBe('cancelled')
        ->and($order->biteshipOrder->biteship_status)->toBe('cancelled')
        ->and($variant->fresh()->stock)->toBe(7); // 5 + 2 pcs dikembalikan
});

it('tidak mengembalikan stok jika restoreStock bernilai false', function () {
    [$order, $variant] = createOrderForCancellation(['status' => Order::STATUS_PAID], null);

    app(OrderCancellationService::class)->cancelByAdmin(
        order: $order,
        reason: 'Stok fisik kosong',
        restoreStock: false,
        attemptMidtransRefund: false,
    );

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED)
        ->and($variant->fresh()->stock)->toBe(5);
});
