<?php

namespace App\Livewire;

use Aliziodev\Biteship\Facades\Biteship;
use App\Models\Order;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Aliziodev\Biteship\Enums\OrderStatus;

#[Layout('layouts.app')]
class OrderTracking extends Component
{
    public Order $order;

    // Tracking / cek resi
    public bool  $isTracking        = false;
    public ?array $trackingData     = null;
    public ?string $trackingError   = null;

    public function mount(Order $order): void
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $this->order = $order->load([
            'biteshipOrder',
            'orderDetails.product',
            'orderDetails.productVariant.color',
            'orderDetails.productVariant.size',
        ]);

        $this->syncMissingWaybill();
    }

    /**
     * Fallback jika webhook order.waybill_id terlambat atau terlewat:
     * tarik ulang detail order Biteship saat halaman lacak dibuka.
     */
    protected function syncMissingWaybill(): void
    {
        if (
            $this->order->payment_status !== 'paid'
            || $this->order->tracking_number
            || ! $this->order->biteshipOrder?->biteship_order_id
        ) {
            return;
        }

        $rateLimitKey = 'sync-waybill:' . $this->order->id;
        if (RateLimiter::tooManyAttempts($rateLimitKey, 1)) {
            return;
        }
        RateLimiter::hit($rateLimitKey, 60);

        try {
            $remote = Biteship::orders()->find($this->order->biteshipOrder->biteship_order_id);

            $this->order->biteshipOrder->update(array_filter([
                'biteship_status' => $remote->status->value,
                'waybill_id'      => $remote->waybill_id ?: null,
            ]));

            $this->order->update(array_filter([
                'shipping_status' => $remote->status->value,
                'tracking_number' => $remote->waybill_id ?: null,
                'status'          => ($remote->waybill_id && $this->order->status === Order::STATUS_PAID)
                    ? Order::STATUS_PROCESSING
                    : null,
            ]));

            $this->order->refresh();
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // =========================================================================
    // Cek Resi via Biteship
    // =========================================================================

    /**
     * Ambil data tracking dari Biteship berdasarkan nomor resi dan kurir order.
     * Dipanggil dari Blade via wire:click.
     */
    public function checkTracking(): void
    {
        $this->trackingData  = null;
        $this->trackingError = null;

        if (! $this->order->tracking_number) {
            $this->trackingError = 'Nomor resi belum tersedia.';
            return;
        }

        if (! $this->order->courier) {
            $this->trackingError = 'Informasi kurir tidak ditemukan.';
            return;
        }

        // Rate limit: maks 10 cek resi per menit per user
        $key = 'tracking-check:' . Auth::id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->trackingError = 'Terlalu banyak percobaan. Coba lagi dalam satu menit.';
            return;
        }
        RateLimiter::hit($key, 60);

        $this->isTracking = true;

        try {
            $tracking = Biteship::tracking()->trackByWaybill(
                $this->order->tracking_number,
                $this->order->courier
            );

                        $this->trackingData = [
                'waybill_id' => data_get($tracking, 'waybill_id') ?? $this->order->tracking_number,
                'courier'    => ['name' => data_get($tracking, 'courier_company') ?? strtoupper($this->order->courier)],
                'status'     => $this->trackingStatusLabel(data_get($tracking, 'status')),
                'history'    => collect($tracking->history)
                    ->reverse()
                    ->map(function ($event) {
                        $time = data_get($event, 'updated_at');
                        $status = data_get($event, 'status');

                        return [
                            'status'     => $this->normalizeTrackingStatus($status),
                            'title'      => $this->trackingHistoryTitle($status),
                            'label'      => $this->trackingHistoryLabel($status),
                            'note'       => $this->trackingHistoryNote($status, data_get($event, 'note')),
                            'updated_at' => $time ? Carbon::parse($time)->toIso8601String() : null,
                            'location'   => null,
                        ];
                    })
                    ->values()
                    ->all(),
            ];

            // Sinkronkan status pesanan jika webhook Biteship sempat tertunda/terlewat
            $updatable = [Order::STATUS_PAID, Order::STATUS_PROCESSING, Order::STATUS_SHIPPED];
            $nextStatus = null;
            if (in_array($this->order->status, $updatable, true)) {
                $nextStatus = match (true) {
                    $tracking->status->value === 'delivered' => Order::STATUS_COMPLETED,
                    in_array($tracking->status->value, ['allocated', 'picking_up', 'picked', 'dropping_off'], true) => Order::STATUS_SHIPPED,
                    default => null,
                };
            }

            $this->order->biteshipOrder?->update(['biteship_status' => $tracking->status->value]);
            $this->order->update(array_filter([
                'shipping_status' => $tracking->status->value,
                'status'          => $nextStatus,
            ]));
            $this->order->refresh();

            $this->trackingError = null;
        } catch (\Exception $e) {
            $this->trackingError = 'Gagal mengambil data tracking. Silakan coba lagi.';
        } finally {
            $this->isTracking = false;
        }
    }

        // Status dari API tracking bisa berupa enum atau string biasa ("in_transit", dst.).
    protected function trackingStatusLabel(mixed $status): string
    {
        if (is_object($status) && method_exists($status, 'label')) {
            return $status->label();
        }

        $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

        // Biteship memakai "in_transit" untuk paket dalam perjalanan (sama dengan dropping_off).
        $value = $value === 'in_transit' ? 'dropping_off' : $value;

        return OrderStatus::tryFrom($value)?->label() ?? ($value ?: '-');
    }

    // =========================================================================
    // Order Status Steps
    // =========================================================================

    protected function steps(): array
    {
        $o = $this->order;

        if (in_array($o->status, [Order::STATUS_CANCELLED, Order::STATUS_EXPIRED], true)) {
            $closedSteps = [
                [
                    'level' => 0,
                    'label' => 'Pesanan Dibuat',
                    'desc'  => 'Pesanan kamu sudah kami terima.',
                    'at'    => $o->created_at,
                    'state' => 'done',
                ],
            ];

            if ($o->paid_at) {
                $closedSteps[] = [
                    'level' => 1,
                    'label' => 'Pembayaran Diterima',
                    'desc'  => 'Pembayaran sudah terkonfirmasi.',
                    'at'    => $o->paid_at,
                    'state' => 'done',
                ];
            }

            $closedSteps[] = $o->status === Order::STATUS_CANCELLED
                ? [
                    'level' => 99,
                    'label' => 'Pesanan Dibatalkan',
                    'desc'  => $o->cancellation_reason
                        ? "Alasan: {$o->cancellation_reason}"
                        : 'Pesanan ini telah dibatalkan.',
                    'at'    => $o->cancelled_at ?? $o->updated_at,
                    'state' => 'cancelled',
                ]
                : [
                    'level' => 99,
                    'label' => 'Pesanan Kedaluwarsa',
                    'desc'  => 'Batas waktu pembayaran telah berakhir.',
                    'at'    => $o->expires_at ?? $o->updated_at,
                    'state' => 'cancelled',
                ];

            return $closedSteps;
        }

        $current = match ($o->status) {
            Order::STATUS_PENDING    => 0,
            Order::STATUS_PAID       => 1,
            Order::STATUS_PROCESSING => 2,
            Order::STATUS_SHIPPED    => 3,
            Order::STATUS_COMPLETED  => 4,
            default                  => 0,
        };

        $definitions = [
            ['level' => 0, 'label' => 'Pesanan Dibuat',       'desc' => 'Pesanan kamu sudah kami terima.',               'at' => $o->created_at],
            ['level' => 1, 'label' => 'Pembayaran Diterima',  'desc' => 'Pembayaran sudah terkonfirmasi.',                'at' => $o->paid_at],
            ['level' => 2, 'label' => 'Pesanan Diproses',     'desc' => 'Pesanan sedang disiapkan dan dikemas.',          'at' => null],
        ];

        $shippingStatus = $this->normalizeTrackingStatus($o->shipping_status);
        $hasPickupStep = in_array($shippingStatus, ['allocated', 'picking_up', 'picked'], true)
            || in_array($o->status, [Order::STATUS_SHIPPED, Order::STATUS_COMPLETED], true);

        if ($hasPickupStep && in_array($shippingStatus, ['allocated', 'picking_up', 'picked'], true)) {
            $definitions[] = [
                'level' => 2.5,
                'label' => 'Dalam Penjemputan',
                'desc'  => 'Kurir sedang menuju lokasi penjemputan paket.',
                'at'    => null,
            ];
            if ($current === 2) {
                $current = 2.5;
            }
        }

        $definitions[] = ['level' => 3, 'label' => 'Dalam Pengiriman', 'desc' => 'Pesanan sudah diserahkan ke kurir.', 'at' => $o->shipped_at];
        $definitions[] = ['level' => 4, 'label' => 'Pesanan Selesai',  'desc' => 'Pesanan sudah diterima.',            'at' => $o->completed_at];

        return array_map(function ($step) use ($current) {
            if ($step['level'] < $current || $current === 4) {
                $step['state'] = 'done';
            } elseif ($step['level'] === $current) {
                $step['state'] = 'current';
            } else {
                $step['state'] = 'upcoming';
            }

            return $step;
        }, $definitions);
    }

    // =========================================================================
    // Render
    // =========================================================================

    public function render()
    {
        return view('livewire.order-tracking', [
            'steps'    => $this->steps(),
            'isClosed' => in_array($this->order->status, [Order::STATUS_CANCELLED, Order::STATUS_EXPIRED], true),
        ]);
    }

    protected function trackingHistoryTitle(mixed $status): string
    {
        $value = $this->normalizeTrackingStatus($status);

        return match ($value) {
            'confirmed', 'scheduled', 'allocated' => 'Permintaan Pengiriman',
            'picking_up', 'picked' => 'Pesanan Sedang Diproses',
            'dropping_off', 'in_transit' => 'Pesanan Sedang Dalam Perjalanan',
            'delivered' => 'Pesanan Telah Sampai',
            'on_hold', 'return_in_transit', 'returned', 'rejected', 'disposed', 'courier_not_found' => 'Pengiriman Bermasalah',
            default => 'Status Pengiriman',
        };
    }

    protected function trackingHistoryLabel(mixed $status): string
    {
        $value = $this->normalizeTrackingStatus($status);

        return match ($value) {
            'confirmed' => 'Permintaan Diterima',
            'scheduled' => 'Terjadwal',
            'allocated' => 'Penjemputan Dijadwalkan',
            'picking_up' => 'Penjemputan',
            'picked' => 'Paket Sudah Dijemput',
            'dropping_off', 'in_transit' => 'Perjalanan',
            'delivered' => 'Tujuan',
            'on_hold' => 'Ditahan',
            'return_in_transit' => 'Dalam Pengembalian',
            'returned' => 'Dikembalikan',
            'rejected' => 'Ditolak oleh Admin',
            'disposed' => 'Paket Dihancurkan',
            'courier_not_found' => 'Kurir Tidak Ditemukan',
            default => $this->trackingStatusLabel($status),
        };
    }

    protected function trackingHistoryNote(mixed $status, mixed $note): string
    {
        $value = $this->normalizeTrackingStatus($status);

        $translated = match ($value) {
            'confirmed' => 'Permintaan pengiriman telah dikonfirmasi.',
            'scheduled' => 'Penjemputan paket sudah dijadwalkan.',
            'allocated' => 'Kurir telah dialokasikan dan siap menjemput paket.',
            'picking_up' => 'Kurir sedang dalam perjalanan menuju lokasi penjemputan.',
            'picked' => 'Paket sudah dijemput oleh kurir.',
            'dropping_off', 'in_transit' => 'Paket sedang dalam perjalanan menuju alamat tujuan.',
            'delivered' => 'Paket sudah berhasil dikirim kepada penerima.',
            'on_hold' => 'Pengiriman ditahan sementara karena terdapat kendala pada pengiriman.',
            'return_in_transit' => 'Paket sedang dikembalikan ke toko.',
            'returned' => 'Paket sudah dikembalikan ke toko.',
            'rejected' => 'Permintaan pengiriman ditolak oleh admin, bukan oleh pembeli atau kurir. Silakan hubungi kami untuk bantuan.',
            'disposed' => 'Paket telah dimusnahkan oleh kurir.',
            'courier_not_found' => 'Kurir belum dapat ditemukan.',
            default => null,
        };

        return $translated ?? (is_string($note) && $note !== '' ? $note : '-');
    }

    protected function normalizeTrackingStatus(mixed $status): string
    {
        $value = $status instanceof \BackedEnum ? $status->value : (string) $status;

        return $value === 'in_transit' ? 'dropping_off' : $value;
    }
}
