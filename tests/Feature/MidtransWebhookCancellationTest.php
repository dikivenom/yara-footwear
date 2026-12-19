<?php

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
use Midtrans\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'midtrans.server_key'    => 'SB-Mid-server-TESTKEY123',
        'midtrans.client_key'    => 'SB-Mid-client-TESTKEY123',
        'midtrans.is_production' => false,
    ]);
});

function createOrderForWebhook(array $overrides = [], int $stock = 4, int $qty = 2): array
{
    $user = User::factory()->create();

    $category = Category::create([
        'name' => 'Heels',
        'slug' => 'heels-' . uniqid(),
        'icon' => 'heels.png',
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'name'        => 'Clara Block Heels',
        'slug'        => 'clara-' . uniqid(),
        'description' => 'Heels pesta',
        'thumbnail'   => 'thumb.jpg',
        'price'       => 200000,
    ]);

    $color = Color::create(['name' => 'Black', 'hex_code' => '#000000']);
    $size  = Size::create(['size' => '37']);

    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'color_id'   => $color->id,
        'size_id'    => $size->id,
        'stock'      => $stock,
    ]);

    $orderCode = Order::generateOrderCode();

    $order = Order::create(array_merge([
        'user_id'           => $user->id,
        'order_code'        => $orderCode,
        'midtrans_order_id' => $orderCode,
        'name'              => $user->name,
        'phone'             => '081234567890',
        'email'             => $user->email,
        'address'           => 'Jl. Suryakencana No. 5',
        'city'              => 'Bogor Tengah',
        'post_code'         => '16123',
        'courier'           => 'jne',
        'shipping_service'  => 'reg',
        'subtotal'          => 400000,
        'delivery_fee'      => 10000,
        'discount'          => 0,
        'grand_total'       => 410000,
        'status'            => Order::STATUS_PAID,
        'payment_status'    => 'paid',
        'paid_at'           => now(),
    ], $overrides));

    OrderDetail::create([
        'order_id'           => $order->id,
        'product_id'         => $product->id,
        'product_variant_id' => $variant->id,
        'price'              => 200000,
        'quantity'           => $qty,
        'subtotal'           => 400000,
    ]);

    Payment::create([
        'order_id'          => $order->id,
        'midtrans_order_id' => $orderCode,
        'status'            => $order->payment_status,
        'transaction_id'    => 'trx-' . uniqid(),
    ]);

    return [$order->fresh(), $variant];
}

function buildMidtransNotification(Order $order, array $payloadOverrides = [], bool $validSignature = true): Notification
{
    $statusCode  = $payloadOverrides['status_code'] ?? '200';
    $grossAmount = $payloadOverrides['gross_amount'] ?? number_format((float) $order->grand_total, 2, '.', '');
    $serverKey   = (string) config('midtrans.server_key');

    $signature = $validSignature
        ? hash('sha512', $order->order_code . $statusCode . $grossAmount . $serverKey)
        : 'invalid-signature-key';

    $data = array_merge([
        'transaction_id'     => 'midtrans-trx-' . uniqid(),
        'order_id'           => $order->order_code,
        'payment_type'       => 'gopay',
        'transaction_status' => 'settlement',
        'fraud_status'       => 'accept',
        'gross_amount'       => $grossAmount,
        'status_code'        => $statusCode,
        'signature_key'      => $signature,
        'transaction_time'   => now()->format('Y-m-d H:i:s'),
    ], $payloadOverrides);

    return new class($data) extends Notification {
        public function __construct(private array $payload)
        {
            // Lewati parent::__construct() agar tidak membaca php://input
        }

        public function __get($name)
        {
            return $this->payload[$name] ?? null;
        }

        public function __isset($name): bool
        {
            return isset($this->payload[$name]);
        }
    };
}

function runWebhookWithNotification(Notification $notification): void
{
    $service = new class(app(CheckoutService::class), $notification) extends MidtransService {
        public function __construct(
            CheckoutService $checkoutService,
            private Notification $fakeNotification
        ) {
            parent::__construct($checkoutService);
        }

        protected function resolveNotification(): Notification
        {
            return $this->fakeNotification;
        }
    };

    $service->handleCallback();
}

it('memperbarui refund_status menjadi refunded saat webhook refund masuk tanpa menimpa alasan pembatalan admin', function () {
    $cancelledAt = now()->subMinutes(10);

    [$order] = createOrderForWebhook([
        'status'              => Order::STATUS_CANCELLED,
        'payment_status'      => 'paid',
        'cancelled_at'        => $cancelledAt,
        'cancelled_by'        => 'admin',
        'cancellation_reason' => 'Stok fisik habis (kesalahan input stok)',
        'refund_status'       => 'pending',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'refund',
        'payment_type'       => 'gopay',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();
    $payment = $order->payments()->first();

    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->refund_status)->toBe('refunded')
        ->and($order->refunded_at)->not->toBeNull()
        ->and($order->cancelled_by)->toBe('admin')
        ->and($order->cancellation_reason)->toBe('Stok fisik habis (kesalahan input stok)')
        ->and($payment->status)->toBe('refunded')
        ->and($payment->transaction_status)->toBe('refund');
});

it('membatalkan order dan mengisi fallback metadata saat full refund dipicu langsung dari Dashboard Midtrans', function () {
    [$order] = createOrderForWebhook([
        'status'         => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'refund_status'  => 'none',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'refund',
        'payment_type'       => 'qris',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();

    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->refund_status)->toBe('refunded')
        ->and($order->refunded_at)->not->toBeNull()
        ->and($order->cancelled_by)->toBe('midtrans')
        ->and($order->cancellation_reason)->toContain('refund');
});

it('mencatat partial_refund di Payment tanpa membatalkan pesanan', function () {
    [$order] = createOrderForWebhook([
        'status'         => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'refund_status'  => 'none',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'partial_refund',
        'payment_type'       => 'qris',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();
    $payment = $order->payments()->first();

    expect($order->status)->toBe(Order::STATUS_PAID)
        ->and($order->refund_status)->toBe('none')
        ->and($payment->transaction_status)->toBe('partial_refund');
});

it('menandai refund_status menjadi pending jika pembayaran settlement terlambat masuk untuk order yang sudah hangus', function (string $finalStatus) {
    [$order] = createOrderForWebhook([
        'status'         => $finalStatus,
        'payment_status' => $finalStatus === Order::STATUS_EXPIRED ? 'expired' : 'cancelled',
        'paid_at'        => null,
        'refund_status'  => 'none',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_id'     => 'trx-late-settlement-001',
        'transaction_status' => 'settlement',
        'payment_type'       => 'bank_transfer',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();
    $payment = $order->payments()->first();

    expect($order->status)->toBe($finalStatus)
        ->and($order->payment_status)->toBe('paid')
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->midtrans_transaction_id)->toBe('trx-late-settlement-001')
        ->and($order->refund_status)->toBe('pending')
        ->and($payment->status)->toBe('paid')
        ->and($payment->transaction_status)->toBe('settlement')
        ->and($payment->paid_at)->not->toBeNull();
})->with([
    Order::STATUS_CANCELLED,
    Order::STATUS_EXPIRED,
]);

it('tidak menimpa status payment refunded jika webhook settlement duplikat datang terlambat', function () {
    [$order] = createOrderForWebhook([
        'status'         => Order::STATUS_CANCELLED,
        'payment_status' => 'paid',
        'refund_status'  => 'refunded',
        'refunded_at'    => now()->subMinutes(5),
    ]);

    $order->payments()->update([
        'status'             => 'refunded',
        'transaction_status' => 'refund',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'settlement',
        'payment_type'       => 'gopay',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();
    $payment = $order->payments()->first();

    expect($order->refund_status)->toBe('refunded')
        ->and($payment->status)->toBe('refunded')
        ->and($payment->transaction_status)->toBe('refund');
});

it('melepas reservasi stok dan mencatat pembatalan saat webhook cancel masuk untuk order pending', function () {
    [$order, $variant] = createOrderForWebhook([
        'status'         => Order::STATUS_PENDING,
        'payment_status' => 'pending',
        'paid_at'        => null,
    ], stock: 4, qty: 2);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'cancel',
        'payment_type'       => 'bank_transfer',
    ]);

    runWebhookWithNotification($notification);

    $order->refresh();
    $variant->refresh();

    expect($order->status)->toBe(Order::STATUS_CANCELLED)
        ->and($order->cancelled_by)->toBe('midtrans')
        ->and($order->cancelled_at)->not->toBeNull()
        ->and($variant->stock)->toBe(6); // 4 + 2
});

it('menolak webhook Midtrans jika signature_key tidak valid', function () {
    [$order] = createOrderForWebhook([
        'status'         => Order::STATUS_PAID,
        'payment_status' => 'paid',
    ]);

    $notification = buildMidtransNotification($order, [
        'transaction_status' => 'refund',
    ], validSignature: false);

    expect(fn () => runWebhookWithNotification($notification))
        ->toThrow(\Exception::class, 'Invalid signature.');

    expect($order->fresh()->refund_status)->toBe('none');
});