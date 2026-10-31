<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;
use Midtrans\Snap;

class MidtransService
{
    public function __construct(
        protected CheckoutService $checkoutService,
    ) {
        Config::$serverKey    = config('services.midtrans.server_key');
        Config::$clientKey    = config('services.midtrans.client_key');
        Config::$isProduction = config('services.midtrans.is_production', false);
        Config::$isSanitized  = true;
        Config::$is3ds        = true;
    }

    /**
     * Buat Snap token untuk payment popup, pakai SDK resmi.
     */
    public function createSnapToken(Order $order): array
    {
        $params = [
            'transaction_details' => [
                'order_id'     => $order->order_code,
                'gross_amount' => (int) $order->grand_total,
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

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Error', ['message' => $e->getMessage()]);
            throw new \Exception('Gagal membuat transaksi Midtrans.');
        }

        Payment::create([
            'order_id'          => $order->id,
            'status'            => 'pending',
            'midtrans_order_id' => $order->order_code,
            'payload'           => $params,
        ]);

        $order->update([
            'midtrans_order_id' => $order->order_code,
        ]);

        return [
            'snap_token' => $snapToken,
        ];
    }

    /**
     * Handle webhook callback dari Midtrans, pakai \Midtrans\Notification
     * yang otomatis fetch status transaksi asli dari server Midtrans
     * (bukan cuma percaya body POST yang masuk).
     */
    public function handleCallback(): void
    {
        try {
            $notification = new Notification();
        } catch (\Exception $e) {
            Log::warning('Midtrans notification gagal diparse', ['message' => $e->getMessage()]);
            throw new \Exception('Invalid notification.');
        }

        $orderCode          = $notification->order_id;
        $transactionStatus  = $notification->transaction_status;
        $fraudStatus        = $notification->fraud_status ?? null;

        DB::transaction(function () use ($orderCode, $transactionStatus, $fraudStatus, $notification) {

            $order = Order::where('order_code', $orderCode)->lockForUpdate()->first();

            if (!$order) {
                Log::warning('Midtrans order not found', ['order_id' => $orderCode]);
                return;
            }

            // IDEMPOTENCY: kalau order sudah final (bukan pending), abaikan callback duplikat.
            if ($order->status !== Order::STATUS_PENDING) {
                Log::info("Webhook Midtrans diabaikan, order {$order->order_code} sudah berstatus {$order->status}");
                return;
            }

            $this->updateOrderStatus($order, $transactionStatus, $fraudStatus, (array) $notification);
        });
    }

    /**
     * Update status order berdasarkan notifikasi Midtrans.
     * Dipanggil dari dalam transaction + lock di handleCallback().
     */
    protected function updateOrderStatus(Order $order, string $transactionStatus, ?string $fraudStatus, array $payload): void
    {
        $paymentStatus = match(true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $transactionStatus === 'settlement'                          => 'paid',
            $transactionStatus === 'pending'                             => 'pending',
            in_array($transactionStatus, ['deny', 'cancel', 'expire'])   => 'failed',
            default                                                       => 'pending',
        };

        $orderStatus = match($paymentStatus) {
            'paid'   => Order::STATUS_PAID,
            'failed' => Order::STATUS_CANCELLED,
            default  => Order::STATUS_PENDING,
        };

        $transactionId = $payload['transaction_id'] ?? null;
        $paymentType   = $payload['payment_type'] ?? null;

        $order->update([
            'payment_status'          => $paymentStatus,
            'status'                  => $orderStatus,
            'payment_type'            => $paymentType,
            'midtrans_transaction_id' => $transactionId,
            'paid_at'                 => $paymentStatus === 'paid' ? now() : null,
        ]);

        Payment::updateOrCreate(
            ['midtrans_transaction_id' => $transactionId],
            [
                'order_id'                => $order->id,
                'method'                  => $paymentType,
                'status'                  => $paymentStatus,
                'transaction_id'          => $transactionId,
                'payment_type'            => $paymentType,
                'midtrans_order_id'       => $order->order_code,
                'midtrans_transaction_id' => $transactionId,
                'fraud_status'            => $fraudStatus,
                'transaction_status'      => $transactionStatus,
                'payload'                 => $payload,
                'paid_at'                 => $paymentStatus === 'paid' ? now() : null,
            ]
        );

        if ($paymentStatus === 'paid') {
            if ($order->user_id) {
                \App\Models\Cart::where('user_id', $order->user_id)
                    ->first()?->items()->delete();
            }
        } elseif ($paymentStatus === 'failed') {
            $this->checkoutService->releaseReservation($order);
        }
    }

    /**
     * Build item details untuk Midtrans.
     * Wajib: total item_details HARUS sama persis dengan gross_amount.
     */
    protected function buildItemDetails(Order $order): array
    {
        $items = $order->orderDetails->map(fn($detail) => [
            'id'       => (string) $detail->product_variant_id,
            'price'    => (int) $detail->price,
            'quantity' => (int) $detail->quantity,
            'name'     => substr($detail->product->name, 0, 50),
        ])->toArray();

        if ($order->delivery_fee > 0) {
            $items[] = [
                'id'       => 'SHIPPING',
                'price'    => (int) $order->delivery_fee,
                'quantity' => 1,
                'name'     => 'Ongkos Kirim',
            ];
        }

        if ($order->discount > 0) {
            $items[] = [
                'id'       => 'DISCOUNT',
                'price'    => -(int) $order->discount,
                'quantity' => 1,
                'name'     => 'Diskon Promo',
            ];
        }

        return $items;
    }
}