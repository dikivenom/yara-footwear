<?php

/**
 * Test jalur HTTP webhook Biteship: request masuk → signature → event → listener → database.
 * Mensimulasikan request yang dikirim Biteship ke POST /biteship/webhook.
 *
 * Lokasi: tests/Feature/Biteship/BiteshipWebhookHttpTest.php
 * Jalankan: docker compose exec app php artisan test --filter=BiteshipWebhookHttp
 *
 * CATATAN: bentuk body mengikuti dokumentasi webhook Biteship. Bandingkan dengan
 * body asli di inspector ngrok (tab Raw) dan sesuaikan field-nya kalau berbeda.
 */

use Aliziodev\Biteship\Events\OrderStatusUpdated;
use Aliziodev\Biteship\Events\OrderWaybillUpdated;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

const WEBHOOK_HEADER = 'X-Yara-Signature';
const WEBHOOK_SECRET = 'rahasia-test';
const BITESHIP_ORDER_ID = 'BITESHIP-HTTP-001';

beforeEach(function () {
    config([
        'biteship.webhook.signature_key' => WEBHOOK_HEADER,
        'biteship.webhook.signature_secret' => WEBHOOK_SECRET,
    ]);
});

function makeOrderForWebhook(string $status): Order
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
        'biteship_order_id' => BITESHIP_ORDER_ID,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return $order;
}

/** Body webhook order.status seperti yang dikirim Biteship. */
function statusBody(string $status): array
{
    return [
        'event' => 'order.status',
        'order_id' => BITESHIP_ORDER_ID,
        'courier_tracking_id' => 'TRK-001',
        'courier_waybill_id' => 'JNE555666777',
        'courier_company' => 'jne',
        'courier_type' => 'reg',
        'status' => $status,
    ];
}

function postWebhook(array $body, ?string $signature = WEBHOOK_SECRET)
{
    $headers = $signature !== null ? [WEBHOOK_HEADER => $signature] : [];

    return test()->postJson('/biteship/webhook', $body, $headers);
}

// ---------------------------------------------------------------------------
// 1. Gerbang HTTP: signature & jenis event
// ---------------------------------------------------------------------------

it('menerima webhook dengan signature benar dan memicu event', function () {
    Event::fake([OrderStatusUpdated::class]);

    postWebhook(statusBody('picked'))
        ->assertOk()
        ->assertJson(['received' => true]);

    Event::assertDispatched(OrderStatusUpdated::class, fn ($e) =>
        $e->payload->order_id === BITESHIP_ORDER_ID
        && $e->payload->status->value === 'picked'
    );
});

it('menolak webhook dengan signature salah dan tidak memicu event', function () {
    Event::fake([OrderStatusUpdated::class]);

    postWebhook(statusBody('picked'), signature: 'secret-palsu')->assertStatus(401);

    Event::assertNotDispatched(OrderStatusUpdated::class);
});

it('menolak webhook tanpa header signature', function () {
    postWebhook(statusBody('picked'), signature: null)->assertStatus(401);
});

it('menolak jenis event yang tidak dikenal', function () {
    postWebhook(['event' => 'order.unknown', 'order_id' => BITESHIP_ORDER_ID])
        ->assertStatus(422);
});

it('memicu event resi untuk webhook order.waybill_id', function () {
    Event::fake([OrderWaybillUpdated::class]);

    postWebhook([
        'event' => 'order.waybill_id',
        'order_id' => BITESHIP_ORDER_ID,
        'courier_tracking_id' => 'TRK-001',
        'courier_waybill_id' => 'JNE555666777',
    ])->assertOk();

    Event::assertDispatched(OrderWaybillUpdated::class, fn ($e) =>
        $e->payload->waybill_id === 'JNE555666777'
    );
});

// ---------------------------------------------------------------------------
// 2. End-to-end: request HTTP sampai database berubah
//    (listener ShouldQueue berjalan langsung karena QUEUE_CONNECTION=sync saat test)
// ---------------------------------------------------------------------------

it('mengubah pesanan menjadi shipped saat webhook dropping_off masuk', function () {
    $order = makeOrderForWebhook(Order::STATUS_PROCESSING);

    postWebhook(statusBody('dropping_off'))->assertOk();

    expect($order->fresh())
        ->status->toBe(Order::STATUS_SHIPPED)
        ->shipping_status->toBe('dropping_off');
});

it('menyelesaikan pesanan saat webhook delivered masuk', function () {
    $order = makeOrderForWebhook(Order::STATUS_SHIPPED);

    postWebhook(statusBody('delivered'))->assertOk();

    expect($order->fresh())
        ->status->toBe(Order::STATUS_COMPLETED)
        ->completed_at->not->toBeNull();
});

it('tidak mengubah database kalau signature salah', function () {
    $order = makeOrderForWebhook(Order::STATUS_PROCESSING);

    postWebhook(statusBody('delivered'), signature: 'secret-palsu')->assertStatus(401);

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);
});

it('menerjemahkan status in_transit dari Biteship menjadi dropping_off', function () {
    $order = makeOrderForWebhook(Order::STATUS_PROCESSING);

    postWebhook(statusBody('in_transit'))->assertOk();

    expect($order->fresh())
        ->status->toBe(Order::STATUS_SHIPPED)
        ->shipping_status->toBe('dropping_off');
});

it('membalas 200 dan mengabaikan status yang tidak dikenal', function () {
    $order = makeOrderForWebhook(Order::STATUS_PROCESSING);

    postWebhook(statusBody('status_baru_biteship'))
        ->assertOk()
        ->assertJson(['ignored' => true]);

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);
});

it('menolak status tidak dikenal kalau signature salah', function () {
    $order = makeOrderForWebhook(Order::STATUS_PROCESSING);

    postWebhook(statusBody('status_baru_biteship'), signature: 'secret-palsu')
        ->assertStatus(401);

    expect($order->fresh()->status)->toBe(Order::STATUS_PROCESSING);
});