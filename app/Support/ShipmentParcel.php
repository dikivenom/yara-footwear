<?php

namespace App\Support;

/**
 * Menyusun item untuk Biteship (cek ongkir dan pembuatan order) dari isi pesanan.
 *
 * Kalau ukuran paket untuk jumlah pasang tertentu sudah diukur dan diisi di
 * config('biteship.parcel_sizes'), seluruh pesanan dikirim sebagai SATU paket
 * dengan berat total dan dimensi hasil ukur. Kalau belum ada, tiap baris dikirim
 * seperti sebelumnya (satu kotak default per pasang).
 */
final class ShipmentParcel
{
    /**
     * @param  array<int, array{name: string, value: int, qty: int}>  $lines
     * @param  array{weight: int, length: int, width: int, height: int}  $defaultItem  ukuran 1 pasang + kotak
     * @param  array<int, array{0: int, 1: int, 2: int}>  $parcelSizes  [jumlahPasang => [panjang, lebar, tinggi]]
     * @return array<int, array<string, int|string>>
     */
    public static function items(array $lines, array $defaultItem, array $parcelSizes = []): array
    {
        $lines = array_values(array_filter($lines, fn ($line) => (int) $line['qty'] > 0));
        $totalQty = array_sum(array_map(fn ($line) => (int) $line['qty'], $lines));

        $size = $parcelSizes[$totalQty] ?? null;

        if ($totalQty > 1 && is_array($size) && count($size) === 3) {
            return [[
                'name'     => "Sandal ({$totalQty} pasang)",
                'value'    => array_sum(array_map(fn ($line) => (int) $line['value'] * (int) $line['qty'], $lines)),
                'weight'   => (int) $defaultItem['weight'] * $totalQty,
                'quantity' => 1,
                'length'   => (int) $size[0],
                'width'    => (int) $size[1],
                'height'   => (int) $size[2],
            ]];
        }

        return array_map(fn ($line) => [
            'name'     => (string) $line['name'],
            'value'    => (int) $line['value'],
            'weight'   => (int) $defaultItem['weight'],
            'quantity' => (int) $line['qty'],
            'length'   => (int) $defaultItem['length'],
            'width'    => (int) $defaultItem['width'],
            'height'   => (int) $defaultItem['height'],
        ], $lines);
    }
}