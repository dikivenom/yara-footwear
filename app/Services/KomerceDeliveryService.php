<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class KomerceDeliveryService
{
    // Kurir Yara => nama kurir di Komerce. POS tidak ada di daftar yang didukung.
    protected const COURIERS = [
        'jne'     => 'JNE',
        'jnt'     => 'J&T',
        'sicepat' => 'SICEPAT',
    ];

    public function __construct(protected RajaOngkirService $rajaOngkir) {}

    public function supports(?string $courier): bool
    {
        return isset(self::COURIERS[$courier]);
    }

    protected function http(): PendingRequest
    {
        return Http::withHeaders(['x-api-key' => config('services.komerce_delivery.api_key')])
            ->baseUrl(rtrim(config('services.komerce_delivery.base_url'), '/'))
            ->acceptJson()
            ->timeout(20);
    }

    // Buat order + minta pickup, simpan nomor resi. Aman dipanggil ulang kalau gagal di tengah.
    public function ship(Order $order, string $pickupDate, string $pickupTime, string $vehicle): Order
    {
        $lock = Cache::lock("ship-order:{$order->id}", 60);

        if (! $lock->get()) {
            throw new \Exception('Pengiriman order ini sedang diproses.');
        }

        try {
            $order->refresh();

            if ($order->tracking_number) {
                throw new \Exception('Order ini sudah punya nomor resi.');
            }

            if (! in_array($order->status, [Order::STATUS_PAID, Order::STATUS_PROCESSING], true)) {
                throw new \Exception('Hanya order yang sudah dibayar yang bisa dikirim.');
            }

            if (! $this->supports($order->courier)) {
                throw new \Exception('Kurir ini belum didukung resi otomatis. Isi nomor resi manual.');
            }

            // Kalau tahap store sudah berhasil sebelumnya, jangan dibuat ulang.
            if (! $order->komerce_order_no) {
                $order->update(['komerce_order_no' => $this->storeOrder($order)]);
            }

            $awb = $this->requestPickup($order->komerce_order_no, $pickupDate, $pickupTime, $vehicle);

            $order->update([
                'tracking_number' => $awb,
                'shipping_status' => 'Diajukan',
                'status'          => Order::STATUS_PROCESSING,
            ]);

            return $order;
        } finally {
            $lock->release();
        }
    }

    protected function storeOrder(Order $order): string
    {
        $shipper = config('services.komerce_delivery.shipper');

        $payload = [
            'order_date'              => now()->format('Y-m-d'),
            'brand_name'              => $shipper['brand'],
            'shipper_name'            => $shipper['name'],
            'shipper_phone'           => $this->phone($shipper['phone']),
            'shipper_destination_id'  => (int) $shipper['destination_id'],
            'shipper_address'         => $shipper['address'],
            'shipper_email'           => $shipper['email'],
            'receiver_name'           => $order->name,
            'receiver_phone'          => $this->phone($order->phone),
            'receiver_destination_id' => $this->destinationId($order),
            'receiver_address'        => "{$order->address}, {$order->city} {$order->post_code}",
            'receiver_email'          => $order->email,
            'shipping'                => self::COURIERS[$order->courier],
            'shipping_type'           => $order->shipping_service,
            'payment_method'          => config('services.komerce_delivery.payment_method'),
            'shipping_cost'           => (int) $order->delivery_fee,
            // TODO: tambahkan field berat dan nilai barang sesuai halaman "Create Order" Komerce.
        ];

        $response = $this->http()->post('/order/api/v1/orders/store', $payload);

        if ($response->failed() || ! $response->json('data.order_no')) {
            Log::error('Komerce store order gagal', ['order' => $order->order_code, 'body' => $response->json()]);
            throw new \Exception('Gagal membuat order di Komerce: ' . $this->errorMessage($response->json()));
        }

        return $response->json('data.order_no');
    }

    protected function requestPickup(string $komerceOrderNo, string $date, string $time, string $vehicle): string
    {
        $response = $this->http()->post('/order/api/v1/pickup/request', [
            'pickup_date'    => $date,
            'pickup_time'    => $time,
            'pickup_vehicle' => $vehicle, // Motor | Mobil | Truk
            'orders'         => [['order_no' => $komerceOrderNo]],
        ]);

        $awb = $response->json('data.0.awb');

        if ($response->failed() || ! $awb) {
            Log::error('Komerce pickup gagal', ['order_no' => $komerceOrderNo, 'body' => $response->json()]);
            throw new \Exception('Gagal meminta pickup: ' . $this->errorMessage($response->json()));
        }

        return $awb;
    }

    // Return isi label PDF (binary) untuk dicetak.
public function label(Order $order): string
{
    $response = $this->http()
        ->withQueryParameters(['page' => 'page_5', 'order_no' => $order->komerce_order_no])
        ->post('/order/api/v1/orders/print-label');

    $base64 = $response->json('data.base_64');

    if ($response->failed() || !$base64) {
        throw new \Exception('Gagal mengambil label: ' . $this->errorMessage($response->json()));
    }

    return base64_decode($base64);
}

    // Pakai destination_id yang tersimpan, kalau kosong cari dari kode pos.
    protected function destinationId(Order $order): int
    {
        if ($order->receiver_destination_id) {
            return (int) $order->receiver_destination_id;
        }

        $result = $this->rajaOngkir->searchByPostalCode($order->post_code);

        if (empty($result['destination_id'])) {
            throw new \Exception("Kode pos {$order->post_code} tidak ditemukan di Komerce.");
        }

        $order->update(['receiver_destination_id' => $result['destination_id']]);

        return (int) $result['destination_id'];
    }

    // Komerce mewajibkan awalan 0 atau 62, bukan +62.
    protected function phone(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone);

        return str_starts_with($phone, '62') || str_starts_with($phone, '0') ? $phone : '0' . $phone;
    }

    protected function errorMessage(?array $body): string
    {
        $detail = $body['data'] ?? null;

        return $body['meta']['message'] ?? (is_string($detail) ? $detail : 'Unknown error');
    }
}