<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\MidtransService;
use Livewire\Component;

#[Layout('layouts.app')]
class OrderDetail extends Component
{
    public Order $order;
    public bool $showCancelModal = false;
    public bool $canPay = false;
    public ?string $snapToken = null;

    public function mount(Order $order): void
    {
        abort_unless($order->user_id === Auth::id(), 403);

        $this->expireIfNeeded($order); // jaring pengaman kalau scheduler mati

        $this->order = $order->load([
            'orderDetails.product',
            'orderDetails.productVariant.color',
            'orderDetails.productVariant.size',
            'promoCode',
            'payments',
        ]);

        $this->canPay = $this->order->status === Order::STATUS_PENDING;

        if ($this->canPay) {
            try {
                $this->snapToken = app(MidtransService::class)->createSnapToken($this->order)['snap_token'];
            } catch (\Exception $e) {
                $this->canPay = false;
                $this->addError('pay', $e->getMessage());
            }
        }
    }

    protected function expireIfNeeded(Order $order): void
    {
        if ($order->status === Order::STATUS_PENDING && $order->expires_at?->isPast()) {
            app(CheckoutService::class)->releaseReservation($order);
            $order->refresh();
        }
    }

    public function openCancelModal(): void
    {
        $this->resetErrorBag('pay');
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->showCancelModal = false;
    }

   public function cancel(): void
    {
        $this->order->refresh();

        if ($this->order->status !== Order::STATUS_PENDING) {
            $this->canPay = false;
            $this->snapToken = null;
            $this->showCancelModal = false;
            $this->addError('pay', 'Hanya pesanan yang belum dibayar yang bisa dibatalkan.');

            return;
        }

        try {
            app(MidtransService::class)->cancelTransaction($this->order);
        } catch (\Exception $e) {
            $this->showCancelModal = false;
            $this->addError('pay', $e->getMessage());

            return;
        }

        app(CheckoutService::class)->releaseReservation(
            $this->order,
            Order::STATUS_CANCELLED,
            'cancelled'
        );

        $this->order->update([
            'cancelled_at'        => now(),
            'cancelled_by'        => 'customer',
            'cancellation_reason' => 'Dibatalkan oleh pelanggan sebelum pembayaran',
        ]);

        $this->order->payments()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $this->order->refresh();
        $this->canPay = false;
        $this->snapToken = null;
        $this->showCancelModal = false;
    }

    // Order yang sudah hangus tidak bisa dibayar lagi (Midtrans menolak order_id yang sama),
    // jadi isi ulang keranjang dari pesanan ini.
    public function reorder(): void
    {
        $cart = app(CartService::class);
        $inCart = $cart->getItems()->pluck('quantity', 'product_variant_id');
        $skipped = [];

        foreach ($this->order->orderDetails as $detail) {
            $missing = $detail->quantity - (int) ($inCart[$detail->product_variant_id] ?? 0);

            if ($missing <= 0) {
                continue; // sudah ada di keranjang, jangan digandakan
            }

            try {
                $cart->addItem($detail->product_variant_id, $missing);
            } catch (\Exception $e) {
                $skipped[] = $detail->product->name;
            }
        }

        $this->dispatch('cart-updated');

        if ($skipped) {
            $this->addError('pay', 'Tidak ditambahkan karena stok tidak cukup: ' . implode(', ', $skipped));
            return;
        }

        $this->redirect(route('cart'), navigate: true);
    }

    public function render()
    {
        return view('livewire.order-detail');
    }
}