<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    protected string $serverKey;
    protected string $clientKey;
    protected bool   $isProduction;
    protected string $snapUrl;

    public function __construct()
    {
        $this->serverKey    = config('services.midtrans.server_key');
        $this->clientKey    = config('services.midtrans.client_key');
        $this->isProduction = config('services.midtrans.is_production', false);
        $this->snapUrl      = $this->isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    /**
     * Buat Snap token untuk payment popup
     */
    public function createSnapToken(Order $order): array
    {
        $payload = [
            'transaction_details' => [
                'order_id'     => $order->order_code,
                'gross_amount' => $order->grand_total,
            ],
            'customer_details' => [
                'first_name' => $order->name,
                'email'      => $order->email,
                'phone'      => $order->phone,
            ],
            'item_details' => $this->buildItemDetails($order),
            'callbacks' => [
                'finish' => route('checkout.finish'),
            ],
        ];

        $response = \Illuminate\Support\Facades\Http::withBasicAuth($this->serverKey, '')
            ->post($this->snapUrl, $payload);

        if ($response->failed()) {
            Log::error('Midtrans Snap Error', $response->json());
            throw new \Exception('Gagal membuat transaksi Midtrans.');
        }

        $data = $response->json();

        // Simpan payment record
        Payment::create([
            'order_id'         => $order->id,
            'status'           => 'pending',
            'midtrans_order_id' => $order->order_code,
            'payload'          => $payload,
        ]);

        // Update order dengan snap token
        $order->update([
            'payment_url'       => $data['redirect_url'],
            'midtrans_order_id' => $order->order_code,
        ]);

        return [
            'snap_token'   => $data['token'],
            'redirect_url' => $data['redirect_url'],
        ];
    }

    /**
     * Handle webhook callback dari Midtrans
     */
    public function handleCallback(array $payload): void
    {
        // Validasi signature
        if (!$this->validateSignature($payload)) {
            Log::warning('Midtrans invalid signature', $payload);
            throw new \Exception('Invalid signature.');
        }

        $order = Order::where('order_code', $payload['order_id'])->first();

        if (!$order) {
            Log::warning('Midtrans order not found', ['order_id' => $payload['order_id']]);
            return;
        }

        $transactionStatus = $payload['transaction_status'];
        $fraudStatus       = $payload['fraud_status'] ?? null;

        // Update order & payment status
        $this->updateOrderStatus($order, $transactionStatus, $fraudStatus, $payload);
    }

    /**
     * Validasi signature dari Midtrans
     */
    public function validateSignature(array $payload): bool
    {
        $orderId           = $payload['order_id'];
        $statusCode        = $payload['status_code'];
        $grossAmount       = $payload['gross_amount'];
        $signatureKey      = $payload['signature_key'];

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->serverKey);

        return hash_equals($expectedSignature, $signatureKey);
    }

    /**
     * Update status order berdasarkan callback Midtrans
     */
    protected function updateOrderStatus(Order $order, string $transactionStatus, ?string $fraudStatus, array $payload): void
    {
        $paymentStatus = match(true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $transactionStatus === 'settlement'                           => 'paid',
            $transactionStatus === 'pending'                              => 'pending',
            in_array($transactionStatus, ['deny', 'cancel', 'expire'])   => 'failed',
            default                                                       => 'pending',
        };

        $orderStatus = match($paymentStatus) {
            'paid'   => 'processing',
            'failed' => 'cancelled',
            default  => 'pending',
        };

        $order->update([
            'payment_status'           => $paymentStatus,
            'status'                   => $orderStatus,
            'payment_type'             => $payload['payment_type'] ?? null,
            'midtrans_transaction_id'  => $payload['transaction_id'] ?? null,
            'paid_at'                  => $paymentStatus === 'paid' ? now() : null,
        ]);

        // Update payment record
        $order->payments()->latest()->first()?->update([
            'status'                   => $paymentStatus,
            'transaction_id'           => $payload['transaction_id'] ?? null,
            'payment_type'             => $payload['payment_type'] ?? null,
            'transaction_status'       => $transactionStatus,
            'fraud_status'             => $fraudStatus,
            'payload'                  => $payload,
            'paid_at'                  => $paymentStatus === 'paid' ? now() : null,
        ]);
    }

    /**
     * Build item details untuk Midtrans
     */
    protected function buildItemDetails(Order $order): array
    {
        $items = $order->orderDetails->map(fn($detail) => [
            'id'       => $detail->product_variant_id,
            'price'    => $detail->price,
            'quantity' => $detail->quantity,
            'name'     => substr($detail->product->name, 0, 50),
        ])->toArray();

        // Tambah ongkir sebagai item
        if ($order->delivery_fee > 0) {
            $items[] = [
                'id'       => 'SHIPPING',
                'price'    => $order->delivery_fee,
                'quantity' => 1,
                'name'     => 'Ongkos Kirim',
            ];
        }

        // Tambah diskon sebagai item negatif
        if ($order->discount > 0) {
            $items[] = [
                'id'       => 'DISCOUNT',
                'price'    => -$order->discount,
                'quantity' => 1,
                'name'     => 'Diskon Promo',
            ];
        }

        return $items;
    }
}