<?php

namespace App\Listeners\Biteship;

use Aliziodev\Biteship\Enums\OrderStatus;
use Aliziodev\Biteship\Events\OrderStatusUpdated;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Log;

/**
 * Menyinkronkan status pengiriman dari webhook Biteship (order.status)
 * ke tabel biteship_orders dan status pesanan toko.
 */
class SyncShipmentStatus implements ShouldQueue
{
    public int $tries = 3;

    public function handle(OrderStatusUpdated $event): void
    {
        $payload = $event->payload;

        $order = Order::whereBiteshipOrderId($payload->order_id)->first();

        if (! $order) {
            Log::warning('Biteship status: order tidak ditemukan', [
                'biteship_order_id' => $payload->order_id,
            ]);

            return;
        }

        $order->biteshipOrder?->update([
            'biteship_status' => $payload->status->value,
        ]);

        $order->update(array_filter([
            'shipping_status' => $payload->status->value,
            'tracking_number' => $payload->waybill_id ?: null,
            'status'          => $this->resolveOrderStatus($order, $payload->status),
        ]));
    }

    /**
     * Terjemahkan status Biteship ke status pesanan toko.
     * Status hanya bergerak maju; pesanan yang sudah selesai/batal tidak diubah.
     */
    private function resolveOrderStatus(Order $order, OrderStatus $shipment): ?string
    {
        $updatable = [
            Order::STATUS_PAID,
            Order::STATUS_PROCESSING,
            Order::STATUS_SHIPPED,
        ];

        if (! in_array($order->status, $updatable, true)) {
            return null;
        }

        return match (true) {
            $shipment->isSuccess()   => Order::STATUS_COMPLETED,
            $shipment->isInTransit() => Order::STATUS_SHIPPED,
            default                  => null,
        };
    }
}