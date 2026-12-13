<?php

namespace App\Services;

use App\Models\Order;
use App\Support\BarcodeSvg;
use Illuminate\Support\Str;

/**
 * Label pengiriman toko (10 x 15 cm) yang dibuat dari data pesanan sendiri,
 * tanpa panggilan API. Dipakai ketika label resmi Biteship (Shipping Label API,
 * paket Grow ke atas) tidak tersedia.
 */
class ShipmentLabelService
{
    /** Berat per pasang sendal + kotak (gram). Samakan dengan CreateBiteshipShipment. */
    private const GRAMS_PER_ITEM = 500;

    /** Kode kurir => file logo di folder public. */
    private const COURIER_LOGOS = [
        'jne' => 'img/logo-jne.png',
        'jnt' => 'img/logo-jnt-2.png',
    ];

    private const MAX_ITEM_LINES = 6;

    public function render(Order $order): string
    {
        $order->loadMissing([
            'biteshipOrder',
            'orderDetails.product',
            'orderDetails.productVariant.color',
            'orderDetails.productVariant.size',
        ]);

        return view('labels.shipment', ['label' => $this->data($order)])->render();
    }

    /** @return array<string, mixed> */
    private function data(Order $order): array
    {
        $origin = (array) config('biteship.default_origin');
        $shipper = (array) config('biteship.default_shipper');

        $courierCode = strtolower((string) $order->courier);
        $waybill = (string) $order->tracking_number;
        $quantity = (int) $order->orderDetails->sum('quantity');

        $items = $order->orderDetails->map(function ($detail) {
            $variant = $detail->productVariant;
            $options = collect([$variant?->color?->name, $variant?->size?->size])->filter()->implode(', ');

            return sprintf(
                '%dx %s%s',
                $detail->quantity,
                Str::limit($detail->product?->name ?? 'Sendal', 40),
                $options !== '' ? " ({$options})" : '',
            );
        })->values();

        return [
            'store_name' => ($shipper['organization'] ?? null)
                ?: ($shipper['contact_name'] ?? null)
                ?: config('app.name'),

            'courier_name' => strtoupper($courierCode),
            'courier_logo' => isset(self::COURIER_LOGOS[$courierCode]) ? asset(self::COURIER_LOGOS[$courierCode]) : null,
            'service'      => trim(strtoupper($courierCode . ' ' . $order->shipping_service)),
            'routing_code' => $this->routingCode($order),

            'waybill'           => $waybill,
            'waybill_barcode'   => BarcodeSvg::code128($waybill, 80),
            'reference'         => $order->order_code,
            'reference_barcode' => BarcodeSvg::code128((string) $order->order_code, 50),

            'quantity' => $quantity,
            'weight'   => $this->formatWeight($quantity * self::GRAMS_PER_ITEM),

            'receiver' => [
                'name'    => $order->name,
                'phone'   => $order->phone,
                'address' => $order->full_address,
            ],
            'sender' => [
                // Sama seperti label bawaan package: nama & telepon dari shipper (branding toko),
                // cadangan dari origin; alamat selalu dari origin.
                'name'    => ($shipper['contact_name'] ?? null) ?: ($origin['contact_name'] ?? ''),
                'phone'   => ($shipper['contact_phone'] ?? null) ?: ($origin['contact_phone'] ?? ''),
                'address' => $origin['address'] ?? '',
            ],

            'items'      => $items->take(self::MAX_ITEM_LINES)->all(),
            'items_more' => max(0, $items->count() - self::MAX_ITEM_LINES),

            'printed_at' => now()->timezone('Asia/Jakarta')->format('d/m/Y H:i'),
        ];
    }

    /** Kode rute (sort code) kurir bila ada di respons Biteship; kosong kalau tidak ada. */
    private function routingCode(Order $order): ?string
    {
        $raw = $order->biteshipOrder?->raw_response;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return data_get($raw, 'courier.routing_code') ?: null;
    }

    private function formatWeight(int $grams): string
    {
        $kg = rtrim(rtrim(number_format($grams / 1000, 2, ',', '.'), '0'), ',');

        return $kg . ' Kg';
    }
}