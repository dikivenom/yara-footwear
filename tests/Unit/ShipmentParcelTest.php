<?php

use App\Support\ShipmentParcel;

beforeEach(function () {
    $this->default = ['weight' => 600, 'length' => 16, 'width' => 30, 'height' => 14];
});

it('tanpa ukuran paket, perilaku lama dipertahankan (satu item per baris)', function () {
    $items = ShipmentParcel::items([['name' => 'Hana Mules', 'value' => 100000, 'qty' => 2]], $this->default);

    expect($items)->toHaveCount(1)
        ->and($items[0]['quantity'])->toBe(2)
        ->and($items[0]['length'])->toBe(16)
        ->and($items[0]['height'])->toBe(14);
});

it('2 pasang dengan ukuran paket terukur dikirim sebagai satu paket', function () {
    $items = ShipmentParcel::items(
        [['name' => 'Hana Mules', 'value' => 100000, 'qty' => 2]],
        $this->default,
        [2 => [30, 20, 13]],
    );

    expect($items)->toHaveCount(1)
        ->and($items[0]['quantity'])->toBe(1)
        ->and($items[0]['weight'])->toBe(1200)
        ->and($items[0]['value'])->toBe(200000)
        ->and([$items[0]['length'], $items[0]['width'], $items[0]['height']])->toBe([30, 20, 13]);
});

it('2 produk berbeda 1 pcs per produk sama dengan 2 pcs satu produk', function () {
    $sizes = [2 => [30, 20, 13]];

    $campur = ShipmentParcel::items([
        ['name' => 'Hana Mules', 'value' => 100000, 'qty' => 1],
        ['name' => 'Eloise Flats', 'value' => 195000, 'qty' => 1],
    ], $this->default, $sizes);

    expect($campur)->toHaveCount(1)
        ->and($campur[0]['weight'])->toBe(1200)
        ->and($campur[0]['value'])->toBe(295000)
        ->and($campur[0]['height'])->toBe(13);
});

it('1 pasang selalu memakai kotak default walau ada ukuran lain', function () {
    $items = ShipmentParcel::items(
        [['name' => 'Hana Mules', 'value' => 100000, 'qty' => 1]],
        $this->default,
        [1 => [10, 10, 10]],
    );

    expect($items[0]['length'])->toBe(16);
});

it('jumlah pasang tanpa ukuran terukur memakai perilaku lama', function () {
    $items = ShipmentParcel::items(
        [['name' => 'Hana Mules', 'value' => 100000, 'qty' => 3]],
        $this->default,
        [2 => [30, 20, 13]],
    );

    expect($items[0]['quantity'])->toBe(3);
});

it('mengabaikan baris dengan qty 0', function () {
    expect(ShipmentParcel::items([['name' => 'x', 'value' => 1, 'qty' => 0]], $this->default))->toBe([]);
});