<?php

namespace App\Livewire;

use App\Services\CartService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Cart extends Component
{
    protected CartService $cart;

    public function boot(CartService $cart): void
    {
        $this->cart = $cart;
    }

    public function goToCheckout()
{
    // Pastikan sesi Buy Now tidak "bocor" ke alur checkout dari Cart biasa.
    app(CartService::class)->clearBuyNow();

    return $this->redirect(route('checkout'), navigate: true);
}

    public function updateQuantity(string|int $variantId, int $quantity): void
    {
        $this->cart->updateQuantity((int) $variantId, $quantity);
        $this->dispatch('cart-updated');
    }

    public function deleteItem(string|int $variantId): void
    {
        $this->cart->removeItem((int) $variantId);
        $this->dispatch('cart-updated');
    }

    public function render()
    {
        return view('livewire.cart', [
            'cartItems' => $this->cart->getItems(),
            'total'     => $this->cart->getSubtotal(),
            'count'     => $this->cart->getCount(),
        ]);
    }
}