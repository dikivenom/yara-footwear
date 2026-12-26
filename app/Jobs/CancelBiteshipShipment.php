<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\OrderCancellationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Membatalkan pengiriman Biteship di luar request (mis. dari webhook refund Midtrans).
 * Kegagalan sementara (timeout, 429, 5xx) dicoba ulang otomatis. Pembatalan lewat
 * admin TIDAK memakai job ini: di sana hasilnya harus diketahui sebelum uang diproses.
 */
class CancelBiteshipShipment implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** Jeda antar percobaan ulang (detik). */
    public array $backoff = [30, 60, 300, 900];

    public function __construct(
        public Order $order,
        public string $reason,
        public string $reasonCode = 'others',
    ) {}

    public function uniqueId(): string
    {
        return 'cancel-biteship-' . $this->order->id;
    }

    public function handle(OrderCancellationService $service): void
    {
        $order = $this->order->fresh(['biteshipOrder']);

        if (! $order) {
            return;
        }

        // Percobaan sebelumnya mungkin sudah membatalkan di Biteship tapi gagal menyimpan status lokal.
        if ($order->biteshipOrder?->biteship_status === 'cancelled') {
            $order->update(['shipping_status' => 'cancelled']);

            return;
        }

        if ($service->cancelBiteshipIfPendingPickup($order, $this->reason, $this->reasonCode)) {
            $order->update(['shipping_status' => 'cancelled']);

            return;
        }

        // Tidak ada order Biteship atau paket sudah dijemput: mengulang tidak akan membantu.
        Log::critical('Pengiriman Biteship tidak dibatalkan (belum ada order atau paket sudah dijemput). Cek manual.', [
            'order_code' => $order->order_code,
            'reason'     => $this->reason,
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::critical('Pembatalan Biteship gagal setelah semua percobaan. Batalkan manual di dashboard Biteship.', [
            'order_code' => $this->order->order_code,
            'error'      => $e->getMessage(),
        ]);
    }
}