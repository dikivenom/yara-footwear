<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;

    public string $selectedImage = '';

    public ?int $selectedColorId = null;

    public ?int $selectedSizeId = null;

    public int $quantity = 1;

    public function mount(Product $product): void
    {
        $this->product = $product->load([
            'category:id,name',
            'productImages:id,product_id,image',
            'productVariants:id,product_id,color_id,size_id,stock',
            'productVariants.color:id,name',
            'productVariants.size:id,size',
            'productColorImages:id,product_id,color_id,image',
        ]);

        $gallery = $this->galleryImages();

        $this->selectedImage = $gallery->first() ?? '';

        $firstInStockVariant = $this->product->productVariants->first(fn($variant) => $variant->stock > 0);

        if ($firstInStockVariant) {
            $this->selectedColorId = $firstInStockVariant->color_id;
            $this->selectedSizeId = $firstInStockVariant->size_id;
        }
    }

    public function setImage(string $image): void
    {
        $this->selectedImage = $image;
    }

    public function selectColor(int $colorId): void
    {
        $this->selectedColorId = $colorId;
        // Tidak ada auto-switch size — biarkan user lihat stok 0
    }

    public function selectSize(int $sizeId): void
    {
        $this->selectedSizeId = $sizeId;
    }

    public function increaseQty(): void
    {
        if ($this->quantity < 99) {
            $this->quantity++;
        }
    }

    public function decreaseQty(): void
    {
        if ($this->quantity > 1) {
            $this->quantity--;
        }
    }

    public function currentStock(): int
    {
        if (! $this->selectedColorId || ! $this->selectedSizeId) {
            return 0;
        }

        $variant = $this->product->productVariants
            ->first(fn($item) => $item->color_id === $this->selectedColorId && $item->size_id === $this->selectedSizeId);

        return (int) ($variant->stock ?? 0);
    }

    public function availableColors(): Collection
    {
        return $this->product->productVariants
            ->filter(fn($variant) => $variant->stock > 0)
            ->values();
    }

    public function availableSizes(): Collection
    {
        return $this->product->productVariants
            ->filter(fn($variant) => $variant->stock > 0)
            ->values();
    }

    public function isColorAvailable(int $colorId): bool
    {
        // Warna available jika punya SETIDAKNYA SATU kombinasi valid dengan stock > 0
        return $this->product->productVariants
            ->where('color_id', $colorId)
            ->where('stock', '>', 0)
            ->isNotEmpty();
    }

    public function isSizeAvailable(int $sizeId): bool
    {
        // Semua size yang ada di produk ini tetap bisa diklik
        // Stok 0 akan ditangani oleh tombol "Stok Habis"
        return $this->product->productVariants
            ->where('size_id', $sizeId)
            ->isNotEmpty();
    }

    protected function isSizeAvailableForColor(?int $sizeId, int $colorId): bool
    {
        if (! $sizeId) {
            return false;
        }

        return $this->availableSizes()
            ->where('color_id', $colorId)
            ->where('size_id', $sizeId)
            ->isNotEmpty();
    }

    protected function isColorAvailableForSize(?int $colorId, int $sizeId): bool
    {
        if (! $colorId) {
            return false;
        }

        return $this->availableColors()
            ->where('color_id', $colorId)
            ->where('size_id', $sizeId)
            ->isNotEmpty();
    }

    public function galleryImages(): Collection
    {
        $images = collect();

        // Tambahkan product images dari repeater terlebih dahulu
        foreach ($this->product->productImages as $item) {
            $images->push($this->toPublicImageUrl($item->image));
        }

        // Tambahkan thumbnail di akhir
        if ($this->product->thumbnail) {
            $images->push($this->toPublicImageUrl($this->product->thumbnail));
        }

        return $images->filter()->unique()->values();
    }

    protected function toPublicImageUrl(?string $path): string
    {
        if (! $path) {
            return 'https://picsum.photos/900/1200';
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        return Storage::url($path);
    }

    public function buyNow(): void
    {
        if (!$this->selectedColorId || !$this->selectedSizeId) return;
        if ($this->currentStock() <= 0) return;

        $variant = $this->product->productVariants
            ->first(fn($v) => $v->color_id === $this->selectedColorId
                && $v->size_id === $this->selectedSizeId);

        if (!$variant) return;

        try {
            if (auth()->check()) {
                app(CartService::class)->addItem($variant->id, $this->quantity);
                $this->dispatch('cart-updated');
                $this->redirect(route('checkout'), navigate: true);
            } else {
                // Guest: simpan ke localStorage dulu
                $item = app(CartService::class)->addItem($variant->id, $this->quantity);
                $this->dispatch('add-to-local-cart', item: $item, quantity: $this->quantity);
                $this->dispatch('cart-updated');

                // Buka modal register/login
               $this->dispatch('open-wishlist-modal', productId: 0, redirectTo: route('checkout'));
            }
        } catch (\Exception $e) {
            \Log::error('BuyNow error', [
                'message'    => $e->getMessage(),
                'product_id' => $this->product->id,
                'variant'    => $this->selectedColorId . '-' . $this->selectedSizeId,
                'user'       => auth()->id(),
            ]);

            $this->addError('buyNow', $e->getMessage());
        }
    }

    public function addToCart(): void
    {
        if (!$this->selectedColorId || !$this->selectedSizeId) return;
        if ($this->currentStock() <= 0) return;

        $variant = $this->product->productVariants
            ->first(fn($v) => $v->color_id === $this->selectedColorId
                && $v->size_id === $this->selectedSizeId);

        if (!$variant) return;

        try {
            if (auth()->check()) {
                app(CartService::class)->addItem($variant->id, $this->quantity);
                $this->dispatch('cart-updated');
            } else {
                // Guest: kirim ke JS untuk disimpan di localStorage
                $item = app(CartService::class)->addItem($variant->id, $this->quantity);
                $this->dispatch('add-to-local-cart', item: $item, quantity: $this->quantity);
                $this->dispatch('cart-updated');
            }
        } catch (\Exception $e) {
            \Log::error('AddToCart error', [
                'message'    => $e->getMessage(),
                'product_id' => $this->product->id,
                'variant'    => $this->selectedColorId . '-' . $this->selectedSizeId,
                'user'       => auth()->id(),
            ]);

            $this->addError('addToCart', $e->getMessage());
        }
    }

    public function render()
    {


        return view('livewire.product-detail')
            ->with([
                'galleryImages' => $this->galleryImages(),
                'colors' => $this->product->productVariants->pluck('color')->filter()->unique('id')->values(),
                'sizes' => $this->product->productVariants->pluck('size')->filter()->unique('id')->values(),
            ])
            ->layout('layouts.app');
    }
}
