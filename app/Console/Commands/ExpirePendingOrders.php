<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Midtrans\Transaction;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire';

    protected $description = 'Ubah pesanan pending yang lewat batas bayar menjadi expired dan kembalikan stok';

    public function handle(MidtransService $midtrans, CheckoutService $checkout): int
    {
        Order::expiredPending()->chunkById(50, function ($orders) use ($midtrans, $checkout) {
            foreach ($orders as $order) {
                // Jangan lepas stok sebelum pasti transaksinya tidak bisa / tidak sudah dibayar.
                try {
                    $midtrans->cancelTransaction($order);
                } catch (\Throwable $e) {
                    if (! $this->isClosedAtMidtrans($order)) {
                        Log::warning('Pesanan lewat batas bayar tidak di-expire, cek status di Midtrans', [
                            'order_code' => $order->order_code,
                        ]);

                        continue;
                    }
                }

                $checkout->releaseReservation($order);
                $this->info("Expired: {$order->order_code}");
            }
        });

        return self::SUCCESS;
    }

    /** MidtransService sudah mengatur konfigurasi SDK saat dibuat. */
    private function isClosedAtMidtrans(Order $order): bool
    {
        try {
            $status = Transaction::status($order->midtrans_order_id ?: $order->order_code);

            return in_array($status->transaction_status ?? '', ['expire', 'cancel', 'deny'], true);
        } catch (\Throwable) {
            return false;
        }
    }
}