<?php

use App\Models\Order;
use App\Services\OrderCancellationService;
use Illuminate\Support\Facades\Cache;

it('menolak pembatalan kedua selagi yang pertama masih diproses', function () {
    $order = (new Order)->forceFill(['id' => 999999]);
    $lock = Cache::lock('order-cancel:999999', 10);
    $lock->get();

    try {
        expect(fn () => app(OrderCancellationService::class)->cancelByAdmin($order, 'Uji klik ganda'))
            ->toThrow(RuntimeException::class, 'sedang diproses');
    } finally {
        $lock->release();
    }
});