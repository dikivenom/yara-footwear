<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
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
        'productImages.color',
        'productVariants.color',
        'productVariants.size',
    ]);

    $gallery = $this->galleryImages();
    $this->selectedImage = $gallery->first() ?? '';

    $firstInStockVariant = $this->product->productVariants->first(fn($variant) => $variant->stock > 0);

    if ($firstInStockVariant) {
        $this->selectedColorId = $firstInStockVariant->color_id;

        // Cari ukuran terkecil yang tersedia untuk warna ini
        $smallestSizeVariant = $this->product->productVariants
            ->where('color_id', $this->selectedColorId)
            ->where('stock', '>', 0)
            ->sortBy(fn($variant) => (float) $variant->size->size)
            ->first();

        $this->selectedSizeId = $smallestSizeVariant?->size_id;
    }
}

protected function syncImageWithColor(): void
{
    if (!$this->selectedColorId) return;

    $colorImage = $this->product->productImages
        ->firstWhere('color_id', $this->selectedColorId);

    if ($colorImage) {
        $this->selectedImage = $this->toPublicImageUrl($colorImage->image);
    }
}


public function setImage(string $image): void
{
    $this->selectedImage = $image;

    $matchedImage = $this->product->productImages->first(function ($item) use ($image) {
        return $this->toPublicImageUrl($item->image) === $image;
    });

    if ($matchedImage && $matchedImage->color_id) {
        $this->selectedColorId = $matchedImage->color_id;
    }
}

public function selectColor(int $colorId): void
{
    $this->selectedColorId = $colorId;
    $this->syncImageWithColor();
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

    // 1. Thumbnail selalu di urutan pertama
    if ($this->product->thumbnail) {
        $images->push($this->toPublicImageUrl($this->product->thumbnail));
    }

    // 2. Gambar umum (tidak ada warnanya)
    $generalImages = $this->product->productImages
        ->whereNull('color_id')
        ->pluck('image');

    foreach ($generalImages as $image) {
        $images->push($this->toPublicImageUrl($image));
    }

    // 3. Gambar yang punya warna (urutan tetap sesuai database)
    $colorImages = $this->product->productImages
        ->whereNotNull('color_id')
        ->pluck('image');

    foreach ($colorImages as $image) {
        $images->push($this->toPublicImageUrl($image));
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
    if (! $this->selectedColorId || ! $this->selectedSizeId) {
        return;
    }

    if ($this->currentStock() <= 0) {
        return;
    }

    $variant = $this->product->productVariants
        ->first(fn ($v) =>
            $v->color_id === $this->selectedColorId &&
            $v->size_id === $this->selectedSizeId
        );

    if (! $variant) {
        return;
    }

    try {
        // Beli Langsung TIDAK masuk cart.
        // Simpan sebagai item khusus checkout.
        app(CartService::class)->setBuyNowItem(
            $variant->id,
            $this->quantity
        );

        if (! auth()->check()) {
            $this->dispatch(
                'show-login-modal',
                redirectTo: route('checkout')
            );

            return;
        }

        $this->redirect(route('checkout'), navigate: true);

    } catch (\Exception $e) {

        \Log::error('BuyNow error', [
            'message'   => $e->getMessage(),
            'product_id' => $this->product->id,
            'variant'   => $this->selectedColorId . '-' . $this->selectedSizeId,
            'user'      => auth()->id(),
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
        // Tandai bahwa aksi terakhir user adalah "Tambah ke Keranjang",
        // supaya checkout_mode selalu mencerminkan aksi terakhir,
        // bukan cuma di-reset di titik tertentu saja (misal goToCheckout()).
        app(CartService::class)->startCartCheckout();

        app(CartService::class)->addItem($variant->id, $this->quantity);
        $this->dispatch('cart-updated');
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
            'sizes' => $this->product->productVariants
                ->pluck('size')
                ->filter()
                ->unique('id')
                ->sortBy(fn($size) => (float) $size->size)
                ->values(),
        ]);
}
}
