<?php

namespace App\Listeners\Biteship;

use Aliziodev\Biteship\Events\OrderWaybillUpdated;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Menyimpan nomor resi saat diterbitkan kurir (webhook order.waybill_id).
 */
class StoreWaybillNumber implements ShouldQueue
{
    public int $tries = 3;

    public function handle(OrderWaybillUpdated $event): void
    {
        $payload = $event->payload;

        $order = Order::whereBiteshipOrderId($payload->order_id)->first();

        if (! $order) {
            Log::warning('Biteship waybill: order tidak ditemukan', [
                'biteship_order_id' => $payload->order_id,
            ]);

            return;
        }

        $order->update(array_filter([
            'tracking_number' => $payload->waybill_id,
            // Resi terbit = paket sedang disiapkan untuk diserahkan ke kurir.
            'status' => $order->status === Order::STATUS_PAID
                ? Order::STATUS_PROCESSING
                : null,
        ]));
    }
}