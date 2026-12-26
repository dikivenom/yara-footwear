<?php

/**
 * Test alur webhook Biteship: endpoint HTTP + listener status & resi.
 *
 * Lokasi: tests/Feature/Biteship/BiteshipWebhookTest.php
 * Jalankan: docker compose exec app php artisan test --filter=BiteshipWebhook
 */

use Aliziodev\Biteship\DTOs\Webhook\OrderStatusPayload;
use Aliziodev\Biteship\DTOs\Webhook\OrderWaybillPayload;
use Aliziodev\Biteship\Enums\OrderStatus;
use Aliziodev\Biteship\Events\OrderStatusUpdated;
use Aliziodev\Biteship\Events\OrderWaybillUpdated;
use App\Listeners\Biteship\StoreWaybillNumber;
use App\Listeners\Biteship\SyncShipmentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Buat order minimal yang sudah terhubung ke order Biteship.
 * Tidak butuh produk/variant karena listener hanya membaca tabel orders & biteship_orders.
 */
function makeShippingOrder(string $status, string $biteshipOrderId = 'BITESHIP-TEST-001'): Order
{
    $order = Order::create([
        'user_id' => User::factory()->create()->id,
        'order_code' => Order::generateOrderCode(),
        'name' => 'Budi Santoso',
        'phone' => '081234567890',
        'email' => 'budi@example.com',
        'address' => 'Jl. Merdeka No. 10',
        'city' => 'Bogor Tengah - Kota, Bogor, Jawa Barat. 16121',
        'post_code' => '16121',
        'destination_area_id' => 'IDNP9IDNC74IDND6715IDZ16121',
        'courier' => 'jne',
        'shipping_service' => 'reg',
        'subtotal' => 150000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 160000,
        'status' => $status,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);

    DB::table('biteship_orders')->insert([
        'orderable_type' => Order::class,
        'orderable_id' => $order->id,
        'biteship_order_id' => $biteshipOrderId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $order;
}

function statusEvent(string $biteshipOrderId, string $status, ?string $waybill = 'JNE123'): OrderStatusUpdated
{
    return new OrderStatusUpdated(new OrderStatusPayload(
        order_id: $biteshipOrderId,
        status: OrderStatus::from($status),
        waybill_id: $waybill,
        courier_tracking_id: null,
        raw: [],
    ));
}

// ---------------------------------------------------------------------------
// 1. Endpoint HTTP /biteship/webhook
// ---------------------------------------------------------------------------

it('membalas 200 untuk ping instalasi dari dashboard Biteship', function () {
    $this->postJson('/biteship/webhook', [])
        ->assertOk()
        ->assertJson(['ok' => true]);
});

it('menolak webhook asli tanpa signature yang benar', function () {
    config([
        'biteship.webhook.signature_key' => 'X-Yara-Signature',
        'biteship.webhook.signature_secret' => 'rahasia-test',
    ]);

    $this->postJson('/biteship/webhook', ['event' => 'order.status'])
        ->assertStatus(401);
});

// ---------------------------------------------------------------------------
// 2. Listener SyncShipmentStatus (order.status)
// ---------------------------------------------------------------------------

it('mengubah pesanan menjadi shipped saat paket dalam perjalanan', function () {
    $order = makeShippingOrder(Order::STATUS_PROCESSING);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', 'dropping_off'));

    expect($order->fresh())
        ->status->toBe(Order::STATUS_SHIPPED)
        ->shipping_status->toBe('dropping_off')
        ->tracking_number->toBe('JNE123');
});

it('mengubah pesanan menjadi completed saat paket terkirim', function () {
    $order = makeShippingOrder(Order::STATUS_SHIPPED);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', 'delivered'));

    expect($order->fresh())
        ->status->toBe(Order::STATUS_COMPLETED)
        ->completed_at->not->toBeNull();
});

it('tidak memundurkan status pesanan yang sudah selesai', function () {
    $order = makeShippingOrder(Order::STATUS_COMPLETED);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', 'dropping_off'));

    expect($order->fresh()->status)->toBe(Order::STATUS_COMPLETED);
});

it('tidak mengubah pesanan yang sudah dibatalkan', function () {
    $order = makeShippingOrder(Order::STATUS_CANCELLED);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', 'delivered'));

    expect($order->fresh()->status)->toBe(Order::STATUS_CANCELLED);
});

it('mengabaikan webhook untuk order Biteship yang tidak dikenal tanpa error', function () {
    makeShippingOrder(Order::STATUS_PROCESSING);

    (new SyncShipmentStatus)->handle(statusEvent('ORDER-TIDAK-ADA', 'delivered'));

    expect(Order::first()->status)->toBe(Order::STATUS_PROCESSING);
});

// ---------------------------------------------------------------------------
// 3. Listener StoreWaybillNumber (order.waybill_id)
// ---------------------------------------------------------------------------

it('menyimpan resi dan memproses pesanan yang baru dibayar', function () {
    $order = makeShippingOrder(Order::STATUS_PAID);

    (new StoreWaybillNumber)->handle(new OrderWaybillUpdated(new OrderWaybillPayload(
        order_id: 'BITESHIP-TEST-001',
        waybill_id: 'JNE777',
        courier_tracking_id: null,
        raw: [],
    )));

    expect($order->fresh())
        ->tracking_number->toBe('JNE777')
        ->status->toBe(Order::STATUS_PROCESSING);
});

it('menyimpan resi tanpa memundurkan pesanan yang sudah dikirim', function () {
    $order = makeShippingOrder(Order::STATUS_SHIPPED);

    (new StoreWaybillNumber)->handle(new OrderWaybillUpdated(new OrderWaybillPayload(
        order_id: 'BITESHIP-TEST-001',
        waybill_id: 'JNE888',
        courier_tracking_id: null,
        raw: [],
    )));

    expect($order->fresh())
        ->tracking_number->toBe('JNE888')
        ->status->toBe(Order::STATUS_SHIPPED);
});


it('memproses pesanan saat kurir menuju lokasi penjemputan', function () {
    $order = makeShippingOrder(Order::STATUS_PAID);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', 'picking_up'));

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);
});

it('mencatat status bermasalah tanpa mengubah status pesanan', function (string $shipmentStatus) {
    $order = makeShippingOrder(Order::STATUS_SHIPPED);

    (new SyncShipmentStatus)->handle(statusEvent('BITESHIP-TEST-001', $shipmentStatus));

    $order = $order->fresh();

    expect($order->status)->toBe(Order::STATUS_SHIPPED)
        ->and($order->shipping_status)->toBe($shipmentStatus)
        ->and($order->shipping_problem)->not->toBeNull();
})->with(['on_hold', 'return_in_transit', 'returned', 'rejected', 'disposed', 'courier_not_found', 'cancelled']);