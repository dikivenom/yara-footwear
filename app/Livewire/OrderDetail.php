<?php

namespace App\Livewire;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;
use App\Services\MidtransService;
use Livewire\Component;

#[Layout('layouts.app')]
class OrderDetail extends Component
{
    public Order $order;

 public function mount(Order $order): void
{
    abort_unless($order->user_id === Auth::id(), 403);

    $this->order = $order->load([
        'orderDetails.product',
        'orderDetails.productVariant.color',
        'orderDetails.productVariant.size',
        'promoCode',
        'payments',
    ]);
}

    public function pay(): void
    {
        try {
            $snap = app(MidtransService::class)->createSnapToken($this->order);
            $this->dispatch('open-midtrans-snap', token: $snap['snap_token']);
        } catch (\Exception $e) {
            $this->addError('pay', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.order-detail');
    }
}