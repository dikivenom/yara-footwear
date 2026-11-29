<?php

/**
 * Unit test murni (tanpa database & tanpa API) untuk format estimasi ongkir.
 *
 * Lokasi: tests/Unit/CheckoutFormatEtdTest.php
 * Jalankan: docker compose exec app php artisan test --filter=CheckoutFormatEtd
 */

use App\Livewire\Checkout;

it('mengubah format estimasi Biteship menjadi teks Bahasa Indonesia', function (string $input, string $expected) {
    expect((new Checkout)->formatEtd($input))->toBe($expected);
})->with([
    'rentang hari'        => ['1 - 2 days', '1-2 hari'],
    'hari yang sama'      => ['2 - 2 days', '2 hari'],
    'same day'            => ['0 - 0 days', 'Same Day'],
    'satuan tunggal'      => ['1 - 1 day', '1 hari'],
    'spasi tidak rapi'    => ['  3-5 days ', '3-5 hari'],
    'format tak dikenal'  => ['besok sampai', 'besok sampai'],
]);