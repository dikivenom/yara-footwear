<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Notification;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct(
        protected CheckoutService $checkoutService,
    ) {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$clientKey    = config('midtrans.client_key');
        Config::$isProduction = config('midtrans.is_production', false);
        Config::$isSanitized  = true;
        Config::$is3ds        = config('midtrans.is_3ds', true);
    }

    /**
     * Buat Snap token untuk payment popup, pakai SDK resmi.
     */
    public function createSnapToken(Order $order): array
    {
        if ($order->expires_at?->isPast()) {
            throw new \Exception('Pesanan ini sudah kedaluwarsa. Silakan pesan lagi.');
        }

        // Reuse token lama kalau order masih pending dan sudah pernah bikin Payment
        // sebelumnya — mencegah panggil API Midtrans berkali-kali untuk order sama.
        $existingPayment = $order->payments()
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->latest()
            ->first();

        if ($existingPayment && $order->status === Order::STATUS_PENDING) {
            return ['snap_token' => $existingPayment->snap_token];
        }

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
            'expiry' => [
                'start_time' => $order->created_at->timezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => max(5, (int) round($order->created_at->diffInMinutes($order->expires_at, true))),
            ],
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
        } catch (\Exception $e) {
            Log::error('Midtrans Snap Error', ['message' => $e->getMessage()]);

            if (str_contains($e->getMessage(), 'already been taken')) {
                throw new \Exception('Order ini sudah pernah diproses sebelumnya. Silakan buat pesanan baru.');
            }

            throw new \Exception('Gagal membuat transaksi Midtrans.');
        }

        // Idempotent terhadap race condition: kalau dua request lolos lock
        // dan sama-sama sampai sini (jarang tapi mungkin), updateOrCreate
        // berbasis order_id mencegah row duplikat untuk Payment awal (pending).
        Payment::updateOrCreate(
            [
                'order_id'       => $order->id,
                'status'         => 'pending',
                'transaction_id' => null,
            ],
            [
                'midtrans_order_id' => $order->order_code,
                'snap_token'        => $snapToken,
                'payload'           => $params,
            ]
        );

        $order->update([
            'midtrans_order_id' => $order->order_code,
        ]);

        return [
            'snap_token' => $snapToken,
        ];
    }

    /**
     * Expire transaksi di Midtrans agar metode pembayaran yang sudah dibuat
     * tidak lagi dapat digunakan setelah order dibatalkan.
     */
    public function expireTransaction(Order $order): void
    {
        try {
            \Midtrans\Transaction::expire($order->order_code);
        } catch (\Exception $e) {
            // 404 berarti transaksi belum dibuat di Midtrans.
            if ($e->getCode() === 404 || str_contains($e->getMessage(), '404')) {
                return;
            }

            Log::warning('Midtrans expire gagal', [
                'order' => $order->order_code,
                'message' => $e->getMessage(),
            ]);

            // Jangan membatalkan order jika status pembayaran tidak pasti.
            throw new \Exception('Pesanan tidak bisa dibatalkan saat ini. Pembayaran mungkin sedang diproses.');
        }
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
            // Transaksi tidak dikenal Midtrans (mis. notifikasi uji dari dashboard):
            // tidak ada yang perlu diproses, cukup dicatat dan dibalas sukses.
            if ($e->getCode() === 404 || str_contains($e->getMessage(), '404')) {
                Log::info('Notifikasi Midtrans untuk transaksi tidak dikenal diabaikan', [
                    'message' => $e->getMessage(),
                ]);

                return;
            }

            Log::warning('Midtrans notification gagal diparse', ['message' => $e->getMessage()]);
            throw new \Exception('Invalid notification.');
        }

        if (! $this->isSignatureValid($notification)) {
            Log::warning('Midtrans signature tidak valid', [
                'order_id' => $notification->order_id ?? null,
            ]);
            throw new \Exception('Invalid signature.');
        }

        $orderCode = $notification->order_id;
        $transactionStatus = $notification->transaction_status;
        $fraudStatus = $notification->fraud_status ?? null;
        $payload = [
            'transaction_id' => $notification->transaction_id,
            'order_id' => $notification->order_id,
            'payment_type' => $notification->payment_type,
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'gross_amount' => $notification->gross_amount,
            'status_code' => $notification->status_code,
            'transaction_time' => $notification->transaction_time ?? null,
        ];

        DB::transaction(function () use ($orderCode, $transactionStatus, $fraudStatus, $notification, $payload) {
            $order = Order::where('order_code', $orderCode)->lockForUpdate()->first();

            if (! $order) {
                Log::warning('Midtrans order not found', ['order_id' => $orderCode]);
                return;
            }

            if ($order->status !== Order::STATUS_PENDING) {
                Log::info('Webhook Midtrans diabaikan, order sudah tidak pending', [
                    'order_code' => $order->order_code,
                    'status' => $order->status,
                    'transaction_status' => $transactionStatus,
                ]);

                if (in_array($order->status, [Order::STATUS_EXPIRED, Order::STATUS_CANCELLED], true)
                    && in_array($transactionStatus, ['settlement', 'capture'], true)) {
                    Log::critical('Pembayaran masuk untuk order yang sudah hangus, perlu refund manual', $payload);
                }

                return;
            }

            $notifiedAmount = (int) round((float) $notification->gross_amount);

            if ($notifiedAmount !== (int) $order->grand_total) {
                Log::warning('Midtrans gross_amount tidak cocok dengan order', [
                    'order_code' => $order->order_code,
                    'expected' => $order->grand_total,
                    'notified' => $notifiedAmount,
                ]);
                throw new \Exception('Jumlah pembayaran tidak sesuai.');
            }

            $this->updateOrderStatus($order, $transactionStatus, $fraudStatus, $payload);
        });
    }

    /**
     * Ambil status terbaru langsung dari Midtrans saat customer kembali
     * dari halaman pembayaran, sebagai fallback jika webhook terlambat.
     */
    public function refreshOrderStatus(Order $order): void
    {
        if ($order->status !== Order::STATUS_PENDING) {
            return;
        }

        try {
            $transaction = Transaction::status($order->order_code);
        } catch (\Exception $e) {
            Log::warning('Gagal mengambil status transaksi Midtrans', [
                'order_code' => $order->order_code,
                'message' => $e->getMessage(),
            ]);

            return;
        }

        if (($transaction->order_id ?? null) !== $order->order_code) {
            Log::warning('Order ID status Midtrans tidak cocok', [
                'order_code' => $order->order_code,
                'midtrans_order_id' => $transaction->order_id ?? null,
            ]);

            return;
        }

        $notifiedAmount = (int) round((float) ($transaction->gross_amount ?? 0));
        if ($notifiedAmount !== (int) $order->grand_total) {
            Log::warning('Gross amount status Midtrans tidak cocok dengan order', [
                'order_code' => $order->order_code,
                'expected' => $order->grand_total,
                'received' => $transaction->gross_amount ?? null,
            ]);

            return;
        }

        $transactionStatus = $transaction->transaction_status ?? null;
        if (! is_string($transactionStatus)) {
            return;
        }

        DB::transaction(function () use ($order, $transaction, $transactionStatus): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder || $lockedOrder->status !== Order::STATUS_PENDING) {
                return;
            }

            $this->updateOrderStatus(
                $lockedOrder,
                $transactionStatus,
                $transaction->fraud_status ?? null,
                (array) $transaction,
            );
        });
    }

/**
 * Verifikasi signature_key sesuai dokumentasi resmi Midtrans:
 * SHA512(order_id + status_code + gross_amount + ServerKey)
 */
protected function isSignatureValid(Notification $notification): bool
{
    $orderId      = $notification->order_id ?? '';
    $statusCode   = $notification->status_code ?? '';
    $grossAmount  = $notification->gross_amount ?? '';
    $signatureKey = $notification->signature_key ?? '';

    if (!$orderId || !$statusCode || !$grossAmount || !$signatureKey) {
        return false;
    }

    $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . Config::$serverKey);

    return hash_equals($expectedSignature, $signatureKey);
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

        if ($paymentStatus === 'failed') {
            // Lepas stok SELAGI status masih pending; method ini yang mengubah status order.
            $isExpire = $transactionStatus === 'expire';

            $this->checkoutService->releaseReservation(
                $order,
                $isExpire ? Order::STATUS_EXPIRED : Order::STATUS_CANCELLED,
                $isExpire ? 'expired' : 'failed',
            );

            $order->update([
                'payment_type'            => $paymentType,
                'midtrans_transaction_id' => $transactionId,
            ]);
        } else {
            $order->update([
                'payment_status'          => $paymentStatus,
                'status'                  => $orderStatus,
                'payment_type'            => $paymentType,
                'midtrans_transaction_id' => $transactionId,
                'paid_at'                 => $paymentStatus === 'paid' ? now() : null,
            ]);
        }

        try {
            Payment::updateOrCreate(
                ['order_id' => $order->id],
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
        } catch (\Illuminate\Database\QueryException $e) {
            // Race condition langka: anggap callback sudah diproses oleh request lain.
            Log::info('Payment sudah ada (idempotent constraint), lanjut.', [
                'transaction_id' => $transactionId,
            ]);
        }

        if ($paymentStatus === 'paid') {
            if ($order->user_id) {
                // Hanya hapus item yang benar-benar dibeli di order ini.
                $variantIds = $order->orderDetails()->pluck('product_variant_id');

                \App\Models\Cart::where('user_id', $order->user_id)->first()
                    ?->items()->whereIn('product_variant_id', $variantIds)->delete();
            }

            // Buat pengiriman setelah transaksi pembayaran commit, di container queue.
            \App\Jobs\CreateBiteshipShipment::dispatch($order)->afterCommit();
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