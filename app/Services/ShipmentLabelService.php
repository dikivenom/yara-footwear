<?php

namespace App\Services;

use Aliziodev\Biteship\Facades\Biteship;
use App\Models\Order;
use RuntimeException;

/**
 * Membuat HTML label pengiriman dari data order Biteship yang sudah tersimpan
 * (tanpa panggilan API tambahan).
 */
class ShipmentLabelService
{
    public function render(Order $order): string
    {
        $biteshipOrder = $order->biteshipOrder;

        if (! $biteshipOrder) {
            throw new RuntimeException('Pesanan ini belum punya order pengiriman Biteship.');
        }

        $raw = $biteshipOrder->raw_response ?? [];

        // Package mengharapkan cash_on_delivery berupa int, sedangkan API Biteship
        // mengembalikan array ['amount' => ..., 'fee' => ...].
        $cod = data_get($raw, 'destination.cash_on_delivery');
        if (is_array($cod)) {
            data_set($raw, 'destination.cash_on_delivery', (int) ($cod['amount'] ?? 0));
        }

        // Resi dari webhook bisa lebih baru daripada raw_response saat order dibuat.
        if ($order->tracking_number && ! data_get($raw, 'courier.waybill_id')) {
            data_set($raw, 'courier.waybill_id', $order->tracking_number);
        }

        $label = Biteship::label()->fromRaw($raw);

        return Biteship::label()->render($label);
    }
}