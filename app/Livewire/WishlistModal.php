<?php

namespace App\Livewire;

use App\Models\Wishlist;
use Livewire\Attributes\On;
use Livewire\Component;

class WishlistModal extends Component
{
    public bool   $showWishlistModal = false;
    public int    $productId         = 0;

    #[On('show-wishlist-modal')]
    public function open(int $productId = 0): void
    {
        $this->productId         = $productId;
        $this->showWishlistModal = true;
    }

    public function close(): void
    {
        $this->showWishlistModal = false;
        $this->productId         = 0;
    }

    public function goToLogin(): void
    {
        $this->close();
        $this->dispatch('show-login-modal', redirectTo: route('account'));
    }

    public function goToRegister(): void
    {
        $this->close();
        $this->dispatch('show-register-modal', redirectTo: route('account'));
    }

    public function render()
    {
        return view('livewire.wishlist-modal');
    }
}