<?php

/**
 * Test aturan status pengiriman (tanpa database & tanpa API).
 *
 * Lokasi: tests/Feature/Biteship/ShipmentStatusTest.php
 * Jalankan: docker compose exec app php artisan test --filter=ShipmentStatusTest
 */

use App\Models\Order;
use App\Support\ShipmentStatus;

it('menerjemahkan status Biteship ke status pesanan toko', function (string $current, string $shipment, ?string $expected) {
    expect(ShipmentStatus::nextOrderStatus($current, $shipment))->toBe($expected);
})->with([
    'dikonfirmasi saat paid'        => [Order::STATUS_PAID, 'confirmed', Order::STATUS_PROCESSING],
    'dialokasikan saat paid'        => [Order::STATUS_PAID, 'allocated', Order::STATUS_PROCESSING],
    'menuju penjemputan'            => [Order::STATUS_PAID, 'picking_up', Order::STATUS_PROCESSING],
    'sudah processing, picking_up'  => [Order::STATUS_PROCESSING, 'picking_up', null],
    'diambil kurir'                 => [Order::STATUS_PROCESSING, 'picked', Order::STATUS_SHIPPED],
    'menuju pelanggan'              => [Order::STATUS_PROCESSING, 'dropping_off', Order::STATUS_SHIPPED],
    'sudah shipped, picked'         => [Order::STATUS_SHIPPED, 'picked', null],
    'terkirim'                      => [Order::STATUS_SHIPPED, 'delivered', Order::STATUS_COMPLETED],
    'ditahan tidak mengubah'        => [Order::STATUS_SHIPPED, 'on_hold', null],
    'retur tidak mengubah'          => [Order::STATUS_SHIPPED, 'return_in_transit', null],
    'dibatalkan kurir tidak ubah'   => [Order::STATUS_PROCESSING, 'cancelled', null],
    'tidak memundurkan completed'   => [Order::STATUS_COMPLETED, 'dropping_off', null],
    'pesanan batal tidak berubah'   => [Order::STATUS_CANCELLED, 'delivered', null],
    'status tidak dikenal'          => [Order::STATUS_SHIPPED, 'status_aneh', null],
]);

it('punya pesan untuk setiap status pengiriman bermasalah', function (string $status) {
    expect(ShipmentStatus::problemMessage($status))->not->toBeNull();
})->with(['on_hold', 'return_in_transit', 'returned', 'rejected', 'disposed', 'courier_not_found', 'cancelled']);

it('tidak menganggap status normal sebagai masalah', function (?string $status) {
    expect(ShipmentStatus::problemMessage($status))->toBeNull();
})->with(['confirmed', 'allocated', 'picking_up', 'picked', 'dropping_off', 'delivered', null]);