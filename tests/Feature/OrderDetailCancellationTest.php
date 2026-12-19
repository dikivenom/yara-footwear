<?php

use App\Livewire\OrderDetail;
use App\Models\Category;
use App\Models\Color;
use App\Models\Order;
use App\Models\OrderDetail as OrderDetailModel;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Services\MidtransService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery\MockInterface;

uses(RefreshDatabase::class);

function seedCustomerOrder(array $orderOverrides = [], int $initialStock = 5, int $qty = 2): array
{
    $user = User::factory()->create();

    $category = Category::create([
        'name' => 'Sandal',
        'slug' => 'sandal-' . uniqid(),
        'icon' => 'sandal.png',
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'name'        => 'Aira Flat Sandal',
        'slug'        => 'aira-' . uniqid(),
        'description' => 'Sandal harian',
        'thumbnail'   => 'thumb.jpg',
        'price'       => 120000,
    ]);

    $color = Color::create(['name' => 'Mocca', 'hex_code' => '#8B6F4E']);
    $size  = Size::create(['size' => '39']);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'color_id'   => $color->id,
        'size_id'    => $size->id,
        'stock'      => $initialStock,
    ]);

    $orderCode = Order::generateOrderCode();

    $order = Order::create(array_merge([
        'user_id'           => $user->id,
        'order_code'        => $orderCode,
        'midtrans_order_id' => $orderCode,
        'name'              => $user->name,
        'phone'             => '081234567890',
        'email'             => $user->email,
        'address'           => 'Jl. Pajajaran No. 10',
        'city'              => 'Bogor Tengah',
        'post_code'         => '16121',
        'courier'           => 'jne',
        'shipping_service'  => 'reg',
        'subtotal'          => 240000,
        'delivery_fee'      => 12000,
        'discount'          => 0,
        'grand_total'       => 252000,
        'status'            => Order::STATUS_PENDING,
        'payment_status'    => 'pending',
        'expires_at'        => now()->addHour(),
    ], $orderOverrides));

    OrderDetailModel::create([
        'order_id'           => $order->id,
        'product_id'         => $product->id,
        'product_variant_id' => $variant->id,
        'price'              => 120000,
        'quantity'           => $qty,
        'subtotal'           => 240000,
    ]);

    if ($order->status === Order::STATUS_PENDING) {
        Payment::create([
            'order_id'          => $order->id,
            'midtrans_order_id' => $orderCode,
            'status'            => 'pending',
            'snap_token'        => 'snap-token-test',
        ]);
    }

    return [$user, $order->fresh(), $variant];
}

it('membatalkan pesanan pending oleh customer, melepas stok, dan mencatat metadata pembatalan', function () {
    [$user, $order, $variant] = seedCustomerOrder([], initialStock: 5, qty: 2);

    $this->partialMock(MidtransService::class, function (MockInterface $mock) use ($order) {
        $mock->shouldReceive('cancelTransaction')
            ->once()
            ->withArgs(fn (Order $arg) => $arg->id === $order->id);
    });

    Livewire::actingAs($user)
        ->test(OrderDetail::class, ['order' => $order])
        ->assertSet('canPay', true)
        ->call('openCancelModal')
        ->assertSet('showCancelModal', true)
        ->call('cancel')
        ->assertHasNoErrors()
        ->assertSet('canPay', false)
        ->assertSet('snapToken', null)
        ->assertSet('showCancelModal', false);

    $order->refresh();
    $variant->refresh();

    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->cancelled_by)->toBe('customer')
        ->and($order->cancelled_at)->not->toBeNull()
        ->and($order->cancellation_reason)->toBe('Dibatalkan oleh pelanggan sebelum pembayaran')
        ->and($order->payments()->where('status', 'cancelled')->count())->toBe(1)
        ->and($variant->stock)->toBe(7); // 5 + 2
});

it('menahan pembatalan dan menjaga stok jika Midtrans menolak cancelTransaction', function () {
    [$user, $order, $variant] = seedCustomerOrder([], initialStock: 5, qty: 2);

    $this->partialMock(MidtransService::class, function (MockInterface $mock) {
        $mock->shouldReceive('cancelTransaction')
            ->once()
            ->andThrow(new \Exception('Pesanan tidak bisa dibatalkan saat ini. Pembayaran mungkin sedang diproses.'));
    });

    Livewire::actingAs($user)
        ->test(OrderDetail::class, ['order' => $order])
        ->call('openCancelModal')
        ->call('cancel')
        ->assertHasErrors(['pay'])
        ->assertSet('showCancelModal', false);

    expect($order->fresh()->status)->toBe(Order::STATUS_PENDING)
        ->and($order->fresh()->cancelled_at)->toBeNull()
        ->and($variant->fresh()->stock)->toBe(5);
});

it('menolak pembatalan oleh customer jika pesanan sudah dibayar', function () {
    [$user, $order, $variant] = seedCustomerOrder([
        'status'         => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'paid_at'        => now(),
    ], initialStock: 5, qty: 2);

    $this->partialMock(MidtransService::class, function (MockInterface $mock) {
        $mock->shouldNotReceive('cancelTransaction');
    });

    Livewire::actingAs($user)
        ->test(OrderDetail::class, ['order' => $order])
        ->assertSet('canPay', false)
        ->call('cancel')
        ->assertHasErrors(['pay']);

    expect($order->fresh()->status)->toBe(Order::STATUS_PAID)
        ->and($variant->fresh()->stock)->toBe(5);
});

it('melarang user lain mengakses detail dan membatalkan pesanan milik customer lain', function () {
    [, $order] = seedCustomerOrder();
    $otherUser = User::factory()->create();

    Livewire::actingAs($otherUser)
        ->test(OrderDetail::class, ['order' => $order])
        ->assertForbidden();
});