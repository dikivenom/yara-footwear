<?php

namespace App\Livewire;

use App\Models\Wishlist;
use Livewire\Component;

class WishlistButton extends Component
{
    public int $productId;
    public bool $isWishlisted = false;

    public function mount(int $productId): void
    {
        $this->productId    = $productId;
        $this->isWishlisted = $this->checkWishlisted();
    }

  public function toggle(): void
{
    if (!auth()->check()) {
        $this->dispatch('show-wishlist-modal', productId: $this->productId);
        return;
    }

    if ($this->isWishlisted) {
        Wishlist::where('user_id', auth()->id())
            ->where('product_id', $this->productId)
            ->delete();
        $this->isWishlisted = false;

        $this->dispatch('wishlist-toast', message: 'Dihapus dari wishlist', showLink: false);
    } else {
        Wishlist::firstOrCreate([
            'user_id'    => auth()->id(),
            'product_id' => $this->productId,
        ]);
        $this->isWishlisted = true;

        $this->dispatch('wishlist-toast', message: 'Ditambahkan ke wishlist', showLink: true);
    }
}

    protected function checkWishlisted(): bool
    {
        if (!auth()->check()) return false;

        return Wishlist::where('user_id', auth()->id())
            ->where('product_id', $this->productId)
            ->exists();
    }

    public function render()
    {
        return view('livewire.wishlist-button');
    }
}