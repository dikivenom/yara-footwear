<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Console\Command;

class ReleaseExpiredOrderReservations extends Command
{
    protected $signature = 'orders:release-expired';
    protected $description = 'Lepas reservasi stok untuk order pending yang sudah melewati batas waktu pembayaran';

    public function handle(CheckoutService $checkoutService): int
    {
        $expiredOrders = Order::expiredPending()->get();

        foreach ($expiredOrders as $order) {
            $checkoutService->releaseReservation($order);
            $this->info("Order {$order->order_code} dilepas, stok dikembalikan.");
        }

        $this->info("Selesai. {$expiredOrders->count()} order diproses.");

        return self::SUCCESS;
    }
}