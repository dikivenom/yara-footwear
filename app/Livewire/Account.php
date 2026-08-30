<?php

namespace App\Livewire;


use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
class Account extends Component
{

    public bool $showWishlistModal = false;
        public string $orderStatus       = ''; 


    #[Url(as: 'tab')]
    public string $activeTab = 'pesanan';



    public function hideWishlist(): void
    {
        $this->showWishlistModal = false;
    }

    public function showWishlist(): void
    {
        $this->showWishlistModal = true;
    }


    public function render()
{
    $orders    = collect();
    $wishlists = collect();

    if (auth()->check()) {
        $orders = auth()->user()
            ->orders()
            ->when($this->orderStatus, fn($q) => $q->where('status', $this->orderStatus))
            ->latest()
            ->get();

        $wishlists = auth()->user()
            ->wishlists()
            ->with('product')
            ->latest()
            ->get();
    }

    return view('livewire.account', [
        'orders'    => $orders,
        'wishlists' => $wishlists,
    ]);
}
}
