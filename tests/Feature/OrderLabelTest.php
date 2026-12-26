<?php

/**
 * Test keamanan halaman cetak label.
 *
 * Lokasi: tests/Feature/OrderLabelTest.php
 * Jalankan: docker compose exec app php artisan test --filter=OrderLabelTest
 */

use App\Models\Order;
use App\Models\User;
use Aliziodev\Biteship\Contracts\BiteshipClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Mockery;

uses(RefreshDatabase::class);

function labelTestOrder(): Order
{
    return Order::create([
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
        'subtotal' => 150000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 160000,
        'status' => Order::STATUS_PAID,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);
}

it('menolak halaman label tanpa tanda tangan URL', function () {
    $order = labelTestOrder();

    $this->get(route('orders.label', $order))->assertForbidden();
});

it('menolak URL label yang sudah kedaluwarsa', function () {
    $order = labelTestOrder();

    $url = URL::temporarySignedRoute('orders.label', now()->subMinute(), ['order' => $order->order_code]);

    $this->get($url)->assertForbidden();
});

it('membalas 404 kalau pesanan belum punya order Biteship', function () {
    $order = labelTestOrder();

    $url = URL::temporarySignedRoute('orders.label', now()->addMinutes(5), ['order' => $order->order_code]);

    $this->get($url)->assertNotFound();
});

it('mengambil PDF label resmi Biteship untuk order yang sudah memiliki resi', function () {
    $order = labelTestOrder();
    $order->update(['tracking_number' => 'JNE123456789']);
    $order->biteshipOrder()->create([
        'biteship_order_id' => 'biteship-order-123',
        'biteship_status' => 'dropping_off',
        'waybill_id' => 'JNE123456789',
    ]);

    $client = Mockery::mock(BiteshipClientInterface::class);
    $client->shouldReceive('get')
        ->once()
        ->withArgs(fn (string $uri, array $query): bool => $uri === '/v1/orders/biteship-order-123/shipping_labels'
            && ($query['paper_size'] ?? null) === '10x15cm'
            && ($query['items_shown'] ?? null) === 'true'
            && ($query['censor_receiver_name'] ?? null) === 'true')
        ->andReturn([
            'success' => true,
            'shipping_label' => ['file_url' => 'https://files.biteship.test/label.pdf'],
        ]);
    app()->instance(BiteshipClientInterface::class, $client);

    Http::fake([
        'https://files.biteship.test/label.pdf' => Http::response('%PDF-1.7 test label', 200),
    ]);

    $url = URL::temporarySignedRoute(
        'orders.shipping-label',
        now()->addMinutes(5),
        ['order' => $order->order_code],
    );

    $this->get($url)
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertSee('%PDF-1.7 test label', false);
});

it('menolak permintaan PDF label tanpa tanda tangan URL', function () {
    $order = labelTestOrder();

    $this->get(route('orders.shipping-label', $order))->assertForbidden();
});