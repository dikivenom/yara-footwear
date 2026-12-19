<?php

use App\Support\ShippingWeight;

function sandal(int $weight, int $l, int $w, int $h, int $qty = 1): array
{
    return ['weight' => $weight, 'length' => $l, 'width' => $w, 'height' => $h, 'quantity' => $qty];
}

it('menghitung berat volumetrik dari dimensi', function () {
    expect(ShippingWeight::volumetricGram(30, 20, 10))->toBe(1000)
        ->and(ShippingWeight::volumetricGram(25, 15, 8))->toBe(500);
});

it('mereproduksi bug: kotak 30x20x10 membuat 2 pcs jadi 2 kg walau berat asli 500 g', function () {
    $satu = ShippingWeight::chargeableGram([sandal(500, 30, 20, 10, 1)]);
    $dua  = ShippingWeight::chargeableGram([sandal(500, 30, 20, 10, 2)]);

    expect(ShippingWeight::billableKg($satu))->toBe(1)
        ->and(ShippingWeight::billableKg($dua))->toBe(2);
});

it('dua produk berbeda di keranjang sama dengan dua pcs produk yang sama', function () {
    $dua    = ShippingWeight::chargeableGram([sandal(500, 30, 20, 10, 2)]);
    $campur = ShippingWeight::chargeableGram([
        sandal(500, 30, 20, 10, 1), // Hana Mules
        sandal(500, 30, 20, 10, 1), // Eloise Flats
    ]);

    expect($campur)->toBe($dua);
});

it('dengan kotak realistis 25x15x8 dan berat 350 g, 2 pcs tetap 1 kg', function () {
    $satu = ShippingWeight::chargeableGram([sandal(350, 25, 15, 8, 1)]);
    $dua  = ShippingWeight::chargeableGram([sandal(350, 25, 15, 8, 2)]);

    expect($satu)->toBe(500)
        ->and(ShippingWeight::billableKg($satu))->toBe(1)
        ->and($dua)->toBe(1000)
        ->and(ShippingWeight::billableKg($dua))->toBe(1);
});

it('memakai berat asli bila lebih besar dari volumetrik', function () {
    expect(ShippingWeight::chargeableGram([sandal(800, 25, 15, 8, 1)]))->toBe(800);
});

it('membulatkan ke atas per kg dan minimal 1 kg', function () {
    $tiga = ShippingWeight::chargeableGram([sandal(350, 25, 15, 8, 3)]); // 1500 g

    expect(ShippingWeight::billableKg($tiga))->toBe(2)
        ->and(ShippingWeight::billableKg(0))->toBe(1)
        ->and(ShippingWeight::billableKg(1001))->toBe(2);
});