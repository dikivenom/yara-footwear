<?php

namespace App\Livewire;

use Aliziodev\Biteship\Facades\Biteship;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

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
                'waybill_id' => $tracking->waybill_id ?? $this->order->tracking_number,
                'courier' => ['name' => $tracking->courier_company ?? strtoupper($this->order->courier)],
                'status' => $tracking->status->label(),
                'history' => $tracking->history
                    ->reverse()
                    ->map(fn ($event) => [
                        'note' => $event->note ?? '-',
                        'updated_at' => $event->updatedAt?->toIso8601String(),
                        'location' => null,
                    ])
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

    // =========================================================================
    // Order Status Steps
    // =========================================================================

    protected function steps(): array
    {
        $o = $this->order;

        $isClosed = in_array($o->status, [Order::STATUS_CANCELLED, Order::STATUS_EXPIRED], true);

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
            ['level' => 3, 'label' => 'Dalam Pengiriman',     'desc' => 'Pesanan sudah diserahkan ke kurir.',             'at' => $o->shipped_at],
            ['level' => 4, 'label' => 'Pesanan Selesai',      'desc' => 'Pesanan sudah diterima.',                        'at' => $o->completed_at],
        ];

        return array_map(function ($step) use ($current, $isClosed) {
            if ($isClosed) {
                $step['state'] = $step['level'] === 0 ? 'done' : 'upcoming';
            } elseif ($step['level'] < $current || $current === 4) {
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
}
