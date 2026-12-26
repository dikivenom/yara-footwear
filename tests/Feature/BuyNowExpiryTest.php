<?php

use App\Services\CartService;

it('menghapus item Buy Now yang lebih dari 15 menit', function () {
    session(['buy_now' => ['variant_id' => 1, 'set_at' => now()->subMinutes(16)->toDateTimeString()]]);

    expect(app(CartService::class)->getBuyNowItem())->toBeNull();
});

it('mempertahankan item Buy Now yang masih baru', function () {
    session(['buy_now' => ['variant_id' => 1, 'set_at' => now()->subMinutes(5)->toDateTimeString()]]);

    expect(app(CartService::class)->getBuyNowItem())->not->toBeNull();
});
