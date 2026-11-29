<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\CartService;
use App\Services\MidtransService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CheckoutFinish extends Component
{
    public string $status = 'pending';

    public function mount(): void
    {
        $cart = app(CartService::class);
        $cart->clearBuyNow();
        $cart->startCartCheckout();

        $order = Order::where('order_code', request('order_id'))
            ->where('user_id', Auth::id())
            ->first();

        if (! $order) {
            $this->redirect(route('account', ['tab' => 'pesanan']), navigate: true);
            return;
        }

        app(MidtransService::class)->refreshOrderStatus($order);
        $order->refresh();

        $this->status = match (true) {
            $order->payment_status === 'paid' => 'success',
            in_array($order->status, [Order::STATUS_EXPIRED, Order::STATUS_CANCELLED], true) => 'failed',
            default => 'pending',
        };
    }

    public function render()
    {
        return view('livewire.checkout-finish')
            ->layout('layouts.app');
    }
}