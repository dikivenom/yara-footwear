<?php

namespace App\Support;

use Picqer\Barcode\BarcodeGeneratorSVG;
use Throwable;

/**
 * Membuat barcode Code 128 sebagai SVG inline (tanpa JavaScript, tanpa internet).
 * Butuh: composer require picqer/php-barcode-generator
 */
class BarcodeSvg
{
    public static function code128(string $value, int $height = 60): string
    {
        if ($value === '' || ! class_exists(BarcodeGeneratorSVG::class)) {
            return '';
        }

        try {
            $svg = (new BarcodeGeneratorSVG())->getBarcode($value, BarcodeGeneratorSVG::TYPE_CODE_128, 2, $height);
        } catch (Throwable) {
            return ''; // karakter yang tidak didukung Code 128; label tetap menampilkan teksnya
        }

        // Buang deklarasi XML/DOCTYPE supaya aman disisipkan di dalam HTML.
        $svg = (string) preg_replace('/^.*?(<svg)/s', '$1', $svg);

        // Pastikan ada viewBox agar barcode bisa diskalakan lewat CSS.
        if (! str_contains($svg, 'viewBox') && preg_match('/width="([\d.]+)"\s+height="([\d.]+)"/', $svg, $m)) {
            $svg = str_replace('<svg ', sprintf('<svg viewBox="0 0 %s %s" ', $m[1], $m[2]), $svg);
        }

        return str_replace('<svg ', '<svg preserveAspectRatio="none" ', $svg);
    }
}