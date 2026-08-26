<?php

namespace App\Livewire;

use App\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Component;

class CartCounter extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->updateCount();
    }

    #[On('cart-updated')]
    public function updateCount(): void
    {
        $this->count = app(CartService::class)->getCount();
    }

  
    #[On('local-cart-count-updated')]
    public function updateLocalCount(int $count): void
    {
        if (!auth()->check()) {
            $this->count = $count;
        }
    }

    public function render()
    {
        return view('livewire.cart-counter');
    }
}
