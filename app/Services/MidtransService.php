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

        if ($order->expires_at && now()->diffInSeconds($order->expires_at, false) < 60) {
            throw new \Exception('Pesanan ini hampir kedaluwarsa. Silakan buat pesanan baru.');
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

        $ttlMinutes = $order->expires_at
            ? (int) floor($order->created_at->diffInSeconds($order->expires_at, false) / 60)
            : 60;

        if ($ttlMinutes < 1) {
            throw new \Exception('Pesanan ini sudah kedaluwarsa. Silakan pesan lagi.');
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
                'unit'       => 'minutes',
                'duration'   => $ttlMinutes,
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
     * Batalkan transaksi pending di Midtrans (Cancel API: POST /v2/{order_id}/cancel)
     * agar VA, QRIS, atau e-wallet tidak lagi bisa dibayar setelah order dibatalkan.
     */
    public function cancelTransaction(Order $order): void
    {
        $midtransId = $order->midtrans_order_id ?: $order->order_code;

        try {
            Transaction::cancel($midtransId);
        } catch (\Throwable $e) {
            // 404 berarti customer baru membuat token Snap dan belum memilih channel pembayaran.
            // Cek status code secara ketat agar angka "404" pada order_id/UUID tidak salah terdeteksi.
            if ((int) $e->getCode() === 404) {
                return;
            }

            Log::warning('Midtrans cancel gagal', [
                'order_code'  => $order->order_code,
                'midtrans_id' => $midtransId,
                'code'        => $e->getCode(),
                'message'     => $e->getMessage(),
            ]);

            // Tahan pembatalan order jika status pembayaran tidak pasti (mis. 412 sudah settled).
            throw new \Exception('Pesanan tidak bisa dibatalkan saat ini. Pembayaran mungkin sedang diproses.');
        }
    }

    /**
     * Alias kompatibilitas untuk pemanggil lama.
     */
    public function expireTransaction(Order $order): void
    {
        $this->cancelTransaction($order);
    }

    public function handleCallback(): void
    {
        try {
            $notification = $this->resolveNotification();
        } catch (\Exception $e) {
            if ((int) $e->getCode() === 404) {
                Log::info('Notifikasi Midtrans untuk transaksi tidak dikenal diabaikan', [
                    'code'    => $e->getCode(),
                    'message' => $e->getMessage(),
                ]);

                return;
            }

            Log::warning('Midtrans notification gagal diparse', [
                'code'    => $e->getCode(),
                'message' => $e->getMessage(),
            ]);
            throw new \Exception('Invalid notification.');
        }

        if (! $this->isSignatureValid($notification)) {
            Log::warning('Midtrans signature tidak valid', [
                'order_id' => $notification->order_id ?? null,
            ]);
            throw new \Exception('Invalid signature.');
        }

        $orderCode         = $notification->order_id;
        $transactionStatus = $notification->transaction_status;
        $fraudStatus       = $notification->fraud_status ?? null;

        $payload = [
            'transaction_id'     => $notification->transaction_id,
            'order_id'           => $notification->order_id,
            'payment_type'       => $notification->payment_type,
            'transaction_status' => $transactionStatus,
            'fraud_status'       => $fraudStatus,
            'gross_amount'       => $notification->gross_amount,
            'status_code'        => $notification->status_code,
            'transaction_time'   => $notification->transaction_time ?? null,
            'refund_amount'      => $notification->refund_amount ?? null,
            'refund_key'         => $notification->refund_key ?? null,
            'refunds'            => $notification->refunds ?? null,
            'bank_confirmed_at'  => $notification->bank_confirmed_at ?? null,
        ];

        // Log respons mentah untuk notifikasi refund agar struktur bank_confirmed_at Sandbox mudah diverifikasi.
        if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
            $rawNotification = [];
            if (method_exists($notification, 'getResponse')) {
                $response = $notification->getResponse();
                $rawNotification = (is_object($response) || is_array($response)) ? (array) $response : [];
                unset($rawNotification['signature_key']);
            }

            Log::info('Midtrans refund notification diterima', [
                'order_code' => $orderCode,
                'raw'        => $rawNotification,
                'payload'    => $payload,
            ]);
        }

        $orderForExternalCancel = null;

        DB::transaction(function () use ($orderCode, $transactionStatus, $fraudStatus, $notification, $payload, &$orderForExternalCancel) {
            $order = Order::where('order_code', $orderCode)->lockForUpdate()->first();

            if (! $order) {
                Log::warning('Midtrans order not found', ['order_id' => $orderCode]);
                return;
            }

            // 1. Tangani notifikasi refund / partial_refund pada order yang sudah paid atau cancelled
            if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                $needsBiteshipCancel = $this->handleRefundNotification($order, $transactionStatus, $payload);

                if ($needsBiteshipCancel) {
                    $orderForExternalCancel = $order;
                }

                return;
            }

            // 2. Order sudah tidak pending (mis. sudah paid, cancelled, atau expired)
            if ($order->status !== Order::STATUS_PENDING) {
                Log::info('Webhook Midtrans diabaikan, order sudah tidak pending', [
                    'order_code'         => $order->order_code,
                    'status'             => $order->status,
                    'transaction_status' => $transactionStatus,
                ]);

                $isPaidTransaction = $transactionStatus === 'settlement'
                    || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

                // Jika dana ternyata masuk setelah order terlanjur cancelled/expired,
                // tandai Perlu Refund agar muncul di antrean Filament Admin.
                if (in_array($order->status, [Order::STATUS_EXPIRED, Order::STATUS_CANCELLED], true)
                    && $isPaidTransaction
                    && $order->payment_status !== 'paid') {
                    $notifiedAmount = (int) round((float) $notification->gross_amount);
                    $expectedAmount = (int) $order->grand_total;

                    if ($notifiedAmount !== $expectedAmount) {
                        Log::critical('Late settlement masuk dengan gross_amount tidak cocok, cek nominal sebelum refund manual', [
                            'order_code'      => $order->order_code,
                            'expected_amount' => $expectedAmount,
                            'notified_amount' => $notifiedAmount,
                            'transaction_id'  => $payload['transaction_id'] ?? null,
                        ]);
                    } else {
                        Log::critical('Pembayaran masuk untuk order yang sudah hangus, perlu refund manual', $payload);
                    }

                    $paidAt = $order->paid_at ?? now();

                    $order->update([
                        'payment_status'          => 'paid',
                        'payment_type'            => $payload['payment_type'] ?? $order->payment_type,
                        'midtrans_transaction_id' => $payload['transaction_id'] ?? $order->midtrans_transaction_id,
                        'paid_at'                 => $paidAt,
                        'refund_status'           => $order->refund_status === 'refunded' ? 'refunded' : 'pending',
                    ]);

                    Payment::updateOrCreate(
                        ['order_id' => $order->id],
                        [
                            'method'                  => $payload['payment_type'] ?? null,
                            'status'                  => 'paid',
                            'transaction_id'          => $payload['transaction_id'] ?? null,
                            'payment_type'            => $payload['payment_type'] ?? null,
                            'midtrans_order_id'       => $order->order_code,
                            'midtrans_transaction_id' => $payload['transaction_id'] ?? null,
                            'fraud_status'            => $fraudStatus,
                            'transaction_status'      => $transactionStatus,
                            'payload'                 => $payload,
                            'paid_at'                 => $paidAt,
                        ]
                    );
                }

                return;
            }

            $notifiedAmount = (int) round((float) $notification->gross_amount);

            if ($notifiedAmount !== (int) $order->grand_total) {
                Log::warning('Midtrans gross_amount tidak cocok dengan order', [
                    'order_code' => $order->order_code,
                    'expected'   => $order->grand_total,
                    'notified'   => $notifiedAmount,
                ]);
                throw new \Exception('Jumlah pembayaran tidak sesuai.');
            }

            $this->updateOrderStatus($order, $transactionStatus, $fraudStatus, $payload);
        });

        // Panggilan HTTP ke Biteship dijalankan di luar DB::transaction agar tidak menahan lock,
        // dan tidak melempar exception agar webhook Midtrans tetap membalas 200 OK.
        if ($orderForExternalCancel) {
            try {
                $biteshipCancelled = app(OrderCancellationService::class)->cancelBiteshipIfPendingPickup(
                    $orderForExternalCancel,
                    "Refund penuh via Dashboard Midtrans ({$transactionStatus})"
                );

                if ($biteshipCancelled) {
                    $orderForExternalCancel->update(['shipping_status' => 'cancelled']);
                } else {
                    Log::critical('Refund penuh dari Midtrans masuk, tetapi pengiriman Biteship tidak dibatalkan (belum ada order atau paket sudah dijemput). Cek manual.', [
                        'order_code' => $orderForExternalCancel->order_code,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::critical('Refund penuh dari Midtrans masuk, tetapi pembatalan Biteship gagal atau paket sudah dijemput', [
                    'order_code' => $orderForExternalCancel->order_code,
                    'error'      => $e->getMessage(),
                ]);
            }

            Log::warning('Refund penuh dari Dashboard Midtrans: stok tidak dikembalikan otomatis, periksa stok fisik secara manual.', [
                'order_code' => $orderForExternalCancel->order_code,
            ]);
        }
    }

    protected function resolveNotification(): Notification
    {
        return new Notification();
    }

    /**
     * Sinkronisasi status refund dari Midtrans tanpa menimpa catatan pembatalan admin.
     * Mengembalikan true jika pesanan baru berpindah dari status aktif ke cancelled
     * (refund penuh langsung dari Dashboard Midtrans) sehingga Biteship perlu dicek.
     */
    protected function handleRefundNotification(Order $order, string $transactionStatus, array $payload): bool
    {
        // Refund sebagian: dana kembali sebagian, pesanan tetap berjalan.
        if ($transactionStatus === 'partial_refund') {
            Payment::where('order_id', $order->id)->get()->each(function (Payment $payment) use ($transactionStatus, $payload) {
                $payment->update([
                    'transaction_status' => $transactionStatus,
                    'payload'            => $payload,
                ]);
            });

            Log::info('Partial refund Midtrans dicatat tanpa mengubah status pesanan', [
                'order_code' => $order->order_code,
            ]);

            return false;
        }

        $isBankConfirmed = $this->isRefundBankConfirmed($payload);
        $wasActiveOrder  = ! in_array($order->status, [
            Order::STATUS_CANCELLED,
            Order::STATUS_EXPIRED,
            Order::STATUS_SHIPPED,
            Order::STATUS_COMPLETED,
        ], true);

        $isFinalRefunded = $isBankConfirmed || $order->refund_status === 'refunded';

        $data = [
            'refund_status' => $isFinalRefunded ? 'refunded' : 'processing', // 'pending' = perlu transfer manual
            'refunded_at'   => $isFinalRefunded ? ($order->refunded_at ?? now()) : $order->refunded_at,
        ];

        // Status pesanan hanya maju: yang sudah dikirim/selesai tidak ditarik mundur.
        if (! in_array($order->status, [Order::STATUS_SHIPPED, Order::STATUS_COMPLETED], true)) {
            $data += [
                'status'              => Order::STATUS_CANCELLED,
                'cancelled_at'        => $order->cancelled_at ?? now(),
                'cancelled_by'        => $order->cancelled_by ?? 'midtrans',
                'cancellation_reason' => $order->cancellation_reason
                    ?? "Refund diproses via Midtrans ({$transactionStatus})",
            ];
        }

        $order->update($data);

        Payment::where('order_id', $order->id)->get()->each(function (Payment $payment) use ($isFinalRefunded, $transactionStatus, $payload) {
            $payment->update([
                'status'             => $isFinalRefunded ? 'refunded' : $payment->status,
                'transaction_status' => $transactionStatus,
                'payload'            => $payload,
            ]);
        });

        return $wasActiveOrder;
    }

    /**
     * Tentukan apakah notifikasi refund sudah dikonfirmasi oleh bank/acquirer.
     * Sesuaikan daftar payment_type setelah memeriksa log mentah refund di Sandbox.
     */
    protected function isRefundBankConfirmed(array $payload): bool
    {
        // Konfirmasi bank (bank_confirmed_at) hanya dipakai untuk kartu kredit.
        // QRIS, e-wallet, dan metode lain dianggap selesai saat notifikasi refund diterima.
        if (($payload['payment_type'] ?? null) !== 'credit_card') {
            return true;
        }

        if (is_array($payload['refunds'] ?? null) && count($payload['refunds']) > 0) {
            foreach ($payload['refunds'] as $refund) {
                $confirmedAt = is_array($refund)
                    ? ($refund['bank_confirmed_at'] ?? null)
                    : ($refund->bank_confirmed_at ?? null);

                if (blank($confirmedAt)) {
                    return false;
                }
            }

            return true;
        }

        return filled($payload['bank_confirmed_at'] ?? null);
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
                'message'    => $e->getMessage(),
            ]);

            return;
        }

        if (($transaction->order_id ?? null) !== $order->order_code) {
            Log::warning('Order ID status Midtrans tidak cocok', [
                'order_code'        => $order->order_code,
                'midtrans_order_id' => $transaction->order_id ?? null,
            ]);

            return;
        }

        $notifiedAmount = (int) round((float) ($transaction->gross_amount ?? 0));
        if ($notifiedAmount !== (int) $order->grand_total) {
            Log::warning('Gross amount status Midtrans tidak cocok dengan order', [
                'order_code' => $order->order_code,
                'expected'   => $order->grand_total,
                'received'   => $transaction->gross_amount ?? null,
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

        if (! $orderId || ! $statusCode || ! $grossAmount || ! $signatureKey) {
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
        $paymentStatus = match (true) {
            $transactionStatus === 'capture' && $fraudStatus === 'accept' => 'paid',
            $transactionStatus === 'settlement'                           => 'paid',
            $transactionStatus === 'pending'                              => 'pending',
            in_array($transactionStatus, ['deny', 'cancel', 'expire'])    => 'failed',
            default                                                       => 'pending',
        };

        $orderStatus = match ($paymentStatus) {
            'paid'   => Order::STATUS_PAID,
            'failed' => Order::STATUS_CANCELLED,
            default  => Order::STATUS_PENDING,
        };

        $transactionId = $payload['transaction_id'] ?? null;
        $paymentType   = $payload['payment_type'] ?? null;

        if ($paymentStatus === 'failed') {
            $isExpire = $transactionStatus === 'expire';

            $this->checkoutService->releaseReservation(
                $order,
                $isExpire ? Order::STATUS_EXPIRED : Order::STATUS_CANCELLED,
                $isExpire ? 'expired' : 'failed',
            );

            $order->update([
                'payment_type'            => $paymentType,
                'midtrans_transaction_id' => $transactionId,
                'cancelled_at'            => $isExpire ? null : ($order->cancelled_at ?? now()),
                'cancelled_by'            => $isExpire ? null : ($order->cancelled_by ?? 'midtrans'),
                'cancellation_reason'     => $isExpire
                    ? null
                    : ($order->cancellation_reason ?? "Dibatalkan oleh sistem Midtrans ({$transactionStatus})"),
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

        // Bungkus dengan nested DB::transaction agar di PostgreSQL memakai SAVEPOINT;
        // jika terjadi QueryException, transaksi luar (hapus keranjang & commit) tidak ikut aborted.
        try {
            DB::transaction(function () use ($order, $paymentType, $paymentStatus, $transactionId, $fraudStatus, $transactionStatus, $payload): void {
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
            });
        } catch (\Illuminate\Database\QueryException $e) {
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
        $items = $order->orderDetails->map(fn ($detail) => [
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