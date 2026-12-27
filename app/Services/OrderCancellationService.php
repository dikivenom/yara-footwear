<?php

namespace App\Services;

use Aliziodev\Biteship\Facades\Biteship;
use App\Models\Order;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config as MidtransConfig;
use Midtrans\Transaction;
use App\Models\PromoCode;
class OrderCancellationService
{
    /**
     * Metode pembayaran yang bisa di-refund lewat Refund API setelah settlement
     * (dokumentasi Midtrans: kartu kredit, GoPay, QRIS, ShopeePay, Akulaku).
     * Selain ini (VA, bank transfer, dll.) refund dilakukan manual.
     */
    private const AUTO_REFUND_TYPES = ['credit_card', 'gopay', 'qris', 'shopeepay', 'akulaku'];

    /**
     * Kode alasan pembatalan yang diterima Biteship (GET /v1/orders/cancellation_reasons).
     * Teks bebas hanya boleh dikirim bersama kode 'others'.
     */
    public const BITESHIP_CANCEL_REASONS = [
        'change_courier' => 'Ingin mengganti kurir',
        'pickup_delay'   => 'Waktu penjemputan terlalu lama',
        'change_address' => 'Ingin mengganti alamat',
        'others'         => 'Alasan lain',
    ];

    public function cancelByAdmin(
        Order $order,
        string $reason,
        bool $restoreStock = true,
        bool $attemptMidtransRefund = true,
        string $biteshipReasonCode = 'others'
    ): void {
        // Satu pesanan hanya boleh diproses satu pembatalan dalam satu waktu (dua tab / klik ganda).
        $lock = Cache::lock('order-cancel:' . $order->id, 120);

        if (! $lock->get()) {
            throw new \RuntimeException('Pembatalan pesanan ini sedang diproses. Tunggu sebentar lalu muat ulang halaman.');
        }

        try {
            $this->performCancellation($order, $reason, $restoreStock, $attemptMidtransRefund, $biteshipReasonCode);
        } finally {
            $lock->release();
        }
    }

    private function performCancellation(
        Order $order,
        string $reason,
        bool $restoreStock,
        bool $attemptMidtransRefund,
        string $biteshipReasonCode
    ): void {
        $order->refresh();

        if (in_array($order->status, [
            Order::STATUS_CANCELLED,
            Order::STATUS_EXPIRED,
            Order::STATUS_SHIPPED,
            Order::STATUS_COMPLETED,
        ], true)) {
            throw new \RuntimeException('Pesanan dengan status saat ini tidak dapat dibatalkan.');
        }

        // 1. Jika sudah ada order Biteship, pastikan belum pickup lalu batalkan.
        //    Kalau gagal/sudah dijemput, proses berhenti sebelum uang disentuh.
        if ($order->biteshipOrder?->biteship_order_id) {
            if (! $this->cancelBiteshipIfPendingPickup($order, $reason, $biteshipReasonCode)) {
                throw new \RuntimeException(
                    'Paket sudah dijemput atau dalam pengiriman (' . $order->biteshipOrder->biteship_status . ') sehingga tidak bisa dibatalkan lewat sistem.'
                );
            }
        }

        // 2. Tangani Midtrans: Cancel API untuk yang belum settled, Refund API untuk yang sudah settled.
        $this->configureMidtrans();
        $midtransId   = $order->midtrans_order_id ?: $order->order_code;
        $refundStatus = 'none';
        $wasPending   = $order->payment_status === 'pending';

        if ($order->payment_status === 'pending') {
            $this->cancelPendingTransaction($order, $midtransId);
        } elseif ($order->payment_status === 'paid') {
            $refundStatus = $attemptMidtransRefund
                ? $this->attemptMidtransRefund($order, $midtransId, $reason)
                : 'pending';
        }

        // 3. Perbarui order dan kembalikan stok (kecuali jika batal karena stok fisik memang habis)
        DB::transaction(function () use ($order, $reason, $restoreStock, $refundStatus, $wasPending) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            // Pesanan belum dibayar bisa lebih dulu dilepas oleh webhook 'cancel' Midtrans
            // atau proses expired, yang SUDAH mengembalikan stok.
            $alreadyReleased = $wasPending
                && in_array($locked->status, [Order::STATUS_CANCELLED, Order::STATUS_EXPIRED], true);

            $order->loadMissing('orderDetails.productVariant');

            if ($restoreStock && ! $alreadyReleased) {
                foreach ($order->orderDetails as $detail) {
                    $detail->productVariant?->increment('stock', $detail->quantity);
                }
            }

            if ($wasPending && ! $alreadyReleased && $order->promo_code_id) {
                PromoCode::where('id', $order->promo_code_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            $order->update([
                'status'              => Order::STATUS_CANCELLED,
                // Pembayaran yang belum selesai ikut berstatus 'failed', sama seperti saat
                // Midtrans mengirim notifikasi cancel/expire. Yang sudah 'paid' tidak diubah.
                'payment_status'      => $locked->payment_status === 'pending' ? 'failed' : $locked->payment_status,
                'shipping_status'     => $order->biteshipOrder ? 'cancelled' : $order->shipping_status,
                'cancelled_at'        => now(),
                'cancelled_by'        => 'admin',
                'cancellation_reason' => $reason,
                'refund_status'       => $refundStatus,
                'refunded_at'         => $refundStatus === 'refunded' ? now() : null,
            ]);
        });
    }

    /**
     * Batalkan pengiriman Biteship selama paket belum dijemput.
     * Return true kalau berhasil dibatalkan, false kalau tidak ada order Biteship
     * atau paket sudah tidak bisa dibatalkan. Exception API dilempar ke pemanggil.
     */
    public function cancelBiteshipIfPendingPickup(Order $order, string $reason, string $reasonCode = 'others'): bool
    {
        $biteship = $order->biteshipOrder;

        if (! $biteship?->biteship_order_id) {
            return false;
        }

        if ($biteship->picked_at !== null || ! $biteship->canCancel()) {
            return false;
        }

        // Kode di luar daftar Biteship dianggap 'others'.
        if (! array_key_exists($reasonCode, self::BITESHIP_CANCEL_REASONS)) {
            $reasonCode = 'others';
        }

        Biteship::orders()->cancel(
            $biteship->biteship_order_id,
            $reasonCode,
            $reasonCode === 'others' ? \Illuminate\Support\Str::limit($reason, 200, '') : null,
        );

        $biteship->update(['biteship_status' => 'cancelled']);

        return true;
    }

    public function markAsRefunded(Order $order, ?string $refundNote = null): void
    {
        if ($order->status !== Order::STATUS_CANCELLED || $order->refund_status !== 'pending') {
            throw new \RuntimeException('Pesanan ini tidak berada dalam status menunggu refund.');
        }

        $reason = $order->cancellation_reason;
        if (filled($refundNote)) {
            $reason = trim(($reason ? $reason . ' | ' : '') . 'Bukti/Catatan Refund: ' . $refundNote);
        }

        $order->update([
            'refund_status'       => 'refunded',
            'refunded_at'         => now(),
            'cancellation_reason' => $reason,
        ]);
    }

    /**
     * Transaksi belum dibayar: Cancel API. 404 = belum ada transaksi di Midtrans (aman).
     * 412 bisa berarti sudah settled, jadi cek status dulu sebelum membatalkan pesanan lokal.
     */
    private function cancelPendingTransaction(Order $order, string $midtransId): void
    {
        try {
            Transaction::cancel($midtransId);

            return;
        } catch (\Throwable $e) {
            $code = (int) $e->getCode();

            Log::info('Midtrans cancel gagal untuk transaksi pending', [
                'order_code'  => $order->order_code,
                'midtrans_id' => $midtransId,
                'code'        => $code,
                'error'       => $e->getMessage(),
            ]);

            if ($code === 404) {
                return;
            }

            if ($code === 412) {
                try {
                    $status = (string) (Transaction::status($midtransId)->transaction_status ?? '');
                } catch (\Throwable) {
                    $status = '';
                }

                // Sudah batal/kedaluwarsa di Midtrans: aman lanjut membatalkan pesanan lokal.
                if (in_array($status, ['cancel', 'expire', 'deny'], true)) {
                    return;
                }
            }

            throw new \RuntimeException('Pesanan tidak bisa dibatalkan saat ini. Pembayaran mungkin sedang diproses.');
        }
    }

    /**
     * Pesanan sudah dibayar. Return refund_status: 'refunded', 'processing', atau 'pending' (manual).
     */
    private function attemptMidtransRefund(Order $order, string $midtransId, string $reason): string
    {
        $type              = (string) $order->payment_type;
        $transactionStatus = (string) $order->payments()->latest('id')->value('transaction_status');

        // Kartu kredit yang masih capture (belum settlement) dibatalkan lewat Cancel API, bukan Refund API.
        if ($type === 'credit_card' && $transactionStatus === 'capture') {
            try {
                Transaction::cancel($midtransId);

                return 'refunded';
            } catch (\Throwable $e) {
                Log::warning('Midtrans void kartu kredit (capture) gagal', [
                    'order_code'  => $order->order_code,
                    'midtrans_id' => $midtransId,
                    'error'       => $e->getMessage(),
                ]);

                return 'pending';
            }
        }

        if (! in_array($type, self::AUTO_REFUND_TYPES, true)) {
            Log::info('Metode pembayaran tidak mendukung auto-refund, lanjut refund manual', [
                'order_code'   => $order->order_code,
                'payment_type' => $type,
            ]);

            return 'pending';
        }

        try {
            Transaction::refund($midtransId, [
                // Kunci tetap per pesanan: kalau admin mengulang, Midtrans menolak refund ganda (406).
                'refund_key' => 'refund-' . $order->order_code,
                'amount'     => (int) $order->grand_total,
                'reason'     => $reason,
            ]);
        } catch (\Throwable $e) {
            // 406 = refund_key sudah dipakai: refund sudah pernah diminta, tunggu webhook.
            if ((int) $e->getCode() === 406) {
                return 'processing';
            }

            Log::warning('Midtrans auto-refund gagal, lanjut refund manual', [
                'order_code'   => $order->order_code,
                'payment_type' => $type,
                'code'         => $e->getCode(),
                'error'        => $e->getMessage(),
            ]);

            return 'pending';
        }

        // Kartu kredit menunggu konfirmasi bank (webhook); metode lain langsung selesai.
        return $type === 'credit_card' ? 'processing' : 'refunded';
    }

    private function configureMidtrans(): void
    {
        MidtransConfig::$serverKey    = (string) config('midtrans.server_key');
        MidtransConfig::$isProduction = (bool) config('midtrans.is_production', false);
        MidtransConfig::$isSanitized  = true;
        MidtransConfig::$is3ds        = true;
    }
}