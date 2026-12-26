<?php

namespace App\Listeners\Biteship;

use Aliziodev\Biteship\Events\OrderStatusUpdated;
use App\Models\Order;
use App\Support\ShipmentStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Menyinkronkan status pengiriman dari webhook Biteship (order.status)
 * ke tabel biteship_orders dan status pesanan toko.
 *
 * Aturan penerjemahan status ada di App\Support\ShipmentStatus.
 */
class SyncShipmentStatus implements ShouldQueue
{
    public int $tries = 3;

    public function handle(OrderStatusUpdated $event): void
    {
        $payload = $event->payload;
        $shipmentStatus = $payload->status->value;

        $order = Order::whereBiteshipOrderId($payload->order_id)->first();

        if (! $order) {
            Log::warning('Biteship status: order tidak ditemukan', [
                'biteship_order_id' => $payload->order_id,
            ]);

            return;
        }

        $order->biteshipOrder?->update([
            'biteship_status' => $shipmentStatus,
        ]);

        $order->update(array_filter([
            'shipping_status' => $shipmentStatus,
            'tracking_number' => $payload->waybill_id ?: null,
            'status'          => ShipmentStatus::nextOrderStatus($order->status, $shipmentStatus),
        ]));

        if (ShipmentStatus::problemMessage($shipmentStatus)) {
            Log::warning('Biteship: pengiriman bermasalah, perlu dicek', [
                'order_code'      => $order->order_code,
                'shipping_status' => $shipmentStatus,
            ]);
        }
    }
}