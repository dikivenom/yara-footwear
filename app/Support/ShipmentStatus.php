<?php

namespace App\Support;

use App\Models\Order;

/**
 * Satu-satunya tempat aturan penerjemahan status pengiriman Biteship
 * ke status pesanan toko, sesuai alur test order Biteship:
 * confirmed -> allocated -> picking_up -> picked -> dropping_off -> delivered
 * (cabang lain: on_hold, return_in_transit, returned, disposed, cancelled).
 */
class ShipmentStatus
{
    /** Status Biteship yang memajukan status pesanan toko. */
    private const ORDER_STATUS_MAP = [
        'confirmed'    => Order::STATUS_PROCESSING,
        'scheduled'    => Order::STATUS_PROCESSING,
        'allocated'    => Order::STATUS_PROCESSING,
        'picking_up'   => Order::STATUS_PROCESSING,
        'picked'       => Order::STATUS_SHIPPED,      // paket sudah di tangan kurir
        'dropping_off' => Order::STATUS_SHIPPED,
        'delivered'    => Order::STATUS_COMPLETED,
    ];

    /** Urutan status pesanan; status hanya boleh bergerak maju. */
    private const RANK = [
        Order::STATUS_PAID       => 1,
        Order::STATUS_PROCESSING => 2,
        Order::STATUS_SHIPPED    => 3,
        Order::STATUS_COMPLETED  => 4,
    ];

    /**
     * Status bermasalah: dicatat di shipping_status dan ditampilkan ke pembeli,
     * tetapi TIDAK mengubah status pesanan (pesanan sudah dibayar, jadi perlu
     * keputusan manual: kirim ulang atau refund).
     */
    private const PROBLEMS = [
        'on_hold'           => 'Pengiriman sedang ditahan oleh kurir karena ada kendala. Kami memantau perkembangannya. Hubungi kami jika berlangsung lama.',
        'return_in_transit' => 'Paket sedang dalam perjalanan kembali ke toko.',
        'returned'          => 'Paket sudah dikembalikan ke toko. Hubungi kami untuk pengiriman ulang atau pengembalian dana.',
        'rejected'          => 'Permintaan pengiriman ditolak oleh admin, bukan oleh pembeli atau kurir. Hubungi kami untuk bantuan.',
        'disposed'          => 'Paket dimusnahkan oleh kurir. Hubungi kami untuk bantuan.',
        'courier_not_found' => 'Kurir belum ditemukan. Kami akan mengatur ulang pengiriman.',
        'cancelled'         => 'Pengiriman dibatalkan. Hubungi kami untuk bantuan.',
    ];

    /** Status pesanan berikutnya, atau null kalau tidak perlu berubah. */
    public static function nextOrderStatus(string $current, string $shipmentStatus): ?string
    {
        $target = self::ORDER_STATUS_MAP[$shipmentStatus] ?? null;

        if ($target === null || ! isset(self::RANK[$current])) {
            return null;
        }

        return self::RANK[$target] > self::RANK[$current] ? $target : null;
    }

    /** Pesan untuk pembeli kalau pengiriman bermasalah, null kalau normal. */
    public static function problemMessage(?string $shipmentStatus): ?string
    {
        return $shipmentStatus ? (self::PROBLEMS[$shipmentStatus] ?? null) : null;
    }
}
