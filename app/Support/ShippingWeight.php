<?php

namespace App\Support;

/**
 * Menghitung berat yang ditagih kurir: yang lebih besar antara berat asli dan
 * berat volumetrik (panjang x lebar x tinggi / pembagi), lalu dibulatkan ke atas per kg.
 */
final class ShippingWeight
{
    /** Pembagi volumetrik umum untuk layanan darat/reguler. */
    public const VOLUMETRIC_DIVISOR = 6000;

    /** Berat volumetrik satu barang dalam gram. */
    public static function volumetricGram(int $length, int $width, int $height, int $divisor = self::VOLUMETRIC_DIVISOR): int
    {
        return (int) ceil(($length * $width * $height) / $divisor * 1000);
    }

    /**
     * Total berat tertagih (gram) untuk daftar item Biteship:
     * ['weight' => gram, 'length', 'width', 'height', 'quantity'].
     *
     * @param  array<int, array<string, int>>  $items
     */
    public static function chargeableGram(array $items, int $divisor = self::VOLUMETRIC_DIVISOR): int
    {
        $total = 0;

        foreach ($items as $item) {
            $perItem = max(
                (int) $item['weight'],
                self::volumetricGram((int) $item['length'], (int) $item['width'], (int) $item['height'], $divisor),
            );

            $total += $perItem * max(1, (int) ($item['quantity'] ?? 1));
        }

        return $total;
    }

    /**
     * Kilogram yang ditagih (dibulatkan ke atas, minimal 1).
     * $toleranceGram: kurir tertentu membulatkan ke bawah jika kelebihan kecil
     * (mis. JNE reguler 300 g, J&T EZ 304 g; angka dari sumber pihak ketiga, verifikasi ke kurir).
     */
    public static function billableKg(int $gram, int $toleranceGram = 0): int
    {
        return max(1, (int) ceil(max(0, $gram - $toleranceGram) / 1000));
    }
}