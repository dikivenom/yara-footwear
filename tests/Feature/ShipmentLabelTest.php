<?php

/**
 * Test label toko (10 x 15 cm) dan pembuat barcode.
 *
 * Lokasi: tests/Feature/ShipmentLabelTest.php
 * Jalankan: docker compose exec app php artisan test --filter=ShipmentLabelTest
 */

use App\Models\Order;
use App\Models\User;
use App\Support\BarcodeSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Picqer\Barcode\BarcodeGeneratorSVG;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'biteship.default_shipper' => [
            'contact_name'  => 'Yara Footwear',
            'contact_phone' => '083806337900',
            'organization'  => 'Yara Footwear',
        ],
        'biteship.default_origin' => [
            'contact_name'  => 'Yara Footwear',
            'contact_phone' => '083806337900',
            'address'       => 'Jl. Selang No.14 Babakan Bogor Tengah',
        ],
    ]);
});

function labelPageOrder(?string $trackingNumber = 'WYB-LABEL-123', bool $withBiteshipOrder = true): Order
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
        'tracking_number' => $trackingNumber,
        'subtotal' => 150000,
        'delivery_fee' => 10000,
        'discount' => 0,
        'grand_total' => 160000,
        'status' => Order::STATUS_PROCESSING,
        'payment_status' => 'paid',
        'paid_at' => now(),
    ]);

    if ($withBiteshipOrder) {
        DB::table('biteship_orders')->insert([
            'orderable_type' => Order::class,
            'orderable_id' => $order->id,
            'biteship_order_id' => 'BITESHIP-LABEL-PAGE-1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    return $order;
}

function signedLabelUrl(Order $order): string
{
    return URL::temporarySignedRoute('orders.label', now()->addMinutes(5), ['order' => $order->order_code]);
}

it('menampilkan resi, alamat, dan data toko pada label', function () {
    $order = labelPageOrder();

    $this->get(signedLabelUrl($order))
        ->assertOk()
        ->assertSee('Nomor Resi - WYB-LABEL-123')
        ->assertSee($order->order_code)
        ->assertSee('Budi Santoso')
        ->assertSee('Jl. Merdeka No. 10')
        ->assertSee('Layanan - JNE REG')
        ->assertSee('Alamat Pengirim:')
        ->assertSee('Jl. Selang No.14 Babakan Bogor Tengah')
        ->assertSee('Yara Footwear')
        ->assertSee('window.print', false);
});

it('menyertakan barcode resi sebagai SVG', function () {
    $order = labelPageOrder();

    $this->get(signedLabelUrl($order))->assertSee('<svg', false);
})->skip(fn () => ! class_exists(BarcodeGeneratorSVG::class), 'picqer/php-barcode-generator belum terpasang');

it('membalas 404 untuk label pesanan yang belum punya resi', function () {
    $order = labelPageOrder(trackingNumber: null);

    $this->get(signedLabelUrl($order))->assertNotFound();
});

it('membalas 404 untuk pesanan tanpa order Biteship', function () {
    $order = labelPageOrder(withBiteshipOrder: false);

    $this->get(signedLabelUrl($order))->assertNotFound();
});

// ---------------------------------------------------------------------------
// BarcodeSvg
// ---------------------------------------------------------------------------

it('membuat barcode SVG yang bisa diskalakan', function () {
    $svg = BarcodeSvg::code128('WYB-1797084608399');

    expect($svg)->toStartWith('<svg')
        ->and($svg)->toContain('viewBox')
        ->and($svg)->not->toContain('<?xml');
})->skip(fn () => ! class_exists(BarcodeGeneratorSVG::class), 'picqer/php-barcode-generator belum terpasang');

it('mengembalikan string kosong untuk nilai kosong', function () {
    expect(BarcodeSvg::code128(''))->toBe('');
});