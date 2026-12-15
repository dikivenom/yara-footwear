<?php

namespace App\Jobs;

use Aliziodev\Biteship\DTOs\Order\OrderRequest;
use Aliziodev\Biteship\Exceptions\ValidationException as BiteshipValidationException;
use Aliziodev\Biteship\Facades\Biteship;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Membuat order pengiriman di Biteship setelah pembayaran terkonfirmasi.
 *
 * Dijalankan di queue (bukan di dalam transaksi webhook Midtrans) supaya:
 * - lock database tidak tertahan selama request HTTP ke Biteship,
 * - kegagalan sementara (timeout, 429, 5xx) otomatis dicoba ulang.
 */
class CreateBiteshipShipment implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** Jeda antar percobaan ulang (detik). */
    public array $backoff = [30, 60, 300, 900];

    /** Berat & dimensi default per pasang sendal beserta kotaknya. */
    private const ITEM_WEIGHT_GRAM = 500;
    private const ITEM_LENGTH_CM   = 30;
    private const ITEM_WIDTH_CM    = 20;
    private const ITEM_HEIGHT_CM   = 10;

    public function __construct(public Order $order)
    {
    }

    /** Satu order hanya boleh punya satu job pembuatan pengiriman yang aktif. */
    public function uniqueId(): string
    {
        return (string) $this->order->id;
    }

    public function handle(): void
    {
        $order = $this->order->fresh(['orderDetails.product', 'biteshipOrder']);

        if (! $this->shouldCreateShipment($order)) {
            return;
        }

        try {
            $response = Biteship::orders()->create($this->buildRequest($order));
        } catch (BiteshipValidationException $e) {
            // Data tidak valid (422) tidak akan berhasil walau dicoba ulang.
            $this->fail($e);

            return;
        }

        $order->createBiteshipOrder($response);

        $order->update(array_filter([
            'shipping_status' => $response->status->value,
            'tracking_number' => $response->waybill_id ?: null,
            'status'          => ($response->waybill_id && $order->status === Order::STATUS_PAID)
                ? Order::STATUS_PROCESSING
                : null,
        ]));

        Log::info('Biteship order dibuat', [
            'order_code'        => $order->order_code,
            'biteship_order_id' => $response->id,
            'waybill_id'        => $response->waybill_id,
        ]);
    }

    public function failed(Throwable $e): void
    {
        Log::error('Gagal membuat Biteship order, perlu dibuat manual', [
            'order_code' => $this->order->order_code,
            'message'    => $e->getMessage(),
        ]);
    }

    private function shouldCreateShipment(?Order $order): bool
    {
        return $order
            && $order->payment_status === 'paid'
            && ! $order->biteshipOrder;
    }

    private function buildRequest(Order $order): OrderRequest
    {
        $request = (new OrderRequest)
            ->defaultOrigin()
            ->destinationAreaId($this->resolveDestinationAreaId($order))
            ->destinationContact($order->name, $order->phone)
            ->destinationAddress($order->address)
            ->courier((string) $order->courier, (string) $order->shipping_service)
            ->referenceId($order->order_code);

        $originLat = config('biteship.default_origin.latitude');
        $originLng = config('biteship.default_origin.longitude');
        if ($originLat !== null && $originLng !== null && $originLat !== '' && $originLng !== '') {
            $request->originCoordinate((float) $originLat, (float) $originLng);
        }

        if ($order->destination_latitude !== null && $order->destination_longitude !== null) {
            $request->destinationCoordinate((float) $order->destination_latitude, (float) $order->destination_longitude);
        }

        foreach ($order->orderDetails as $detail) {
            $request->addItem([
                'name'     => $detail->product?->name ?? 'Sendal',
                'value'    => (int) $detail->price,
                'weight'   => self::ITEM_WEIGHT_GRAM,
                'quantity' => (int) $detail->quantity,
                'length'   => self::ITEM_LENGTH_CM,
                'width'    => self::ITEM_WIDTH_CM,
                'height'   => self::ITEM_HEIGHT_CM,
            ]);
        }

        return $request;
    }

    /**
     * Pakai area_id yang dipilih saat checkout (sama dengan yang dipakai
     * menghitung ongkir). Fallback ke pencarian kode pos untuk order lama.
     */
    private function resolveDestinationAreaId(Order $order): string
    {
        if ($order->destination_area_id) {
            return (string) $order->destination_area_id;
        }

        $area = collect(Biteship::maps()->areas((string) $order->post_code))
            ->first(fn ($area) => (string) ($area['postal_code'] ?? '') === (string) $order->post_code);

        if (! $area) {
            throw new RuntimeException("Area tujuan tidak ditemukan untuk kode pos {$order->post_code}.");
        }

        return (string) $area['id'];
    }
}