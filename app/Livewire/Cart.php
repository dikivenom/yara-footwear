<?php

namespace App\Livewire;

use App\Services\CartService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function getPreparedCartItem($item): array
    {
        $isDb = !is_array($item);

        $product = $isDb
            ? $item->productVariant->product ?? null
            : null;

        $colorId = $isDb
            ? $item->productVariant->color_id ?? null
            : null;

        $colorImage = $isDb && $product
            ? $product->productImages->firstWhere('color_id', $colorId)
            : null;

        $thumbnail = $isDb
            ? (
                $colorImage
                    ? Storage::url($colorImage->image)
                    : $product?->thumbnail_url ?? asset('img/default-product.png')
            )
            : (
                Str::startsWith($item['thumbnail'], ['http://', 'https://'])
                    ? $item['thumbnail']
                    : Storage::url($item['thumbnail'])
            );

        return [
            'variantId' => $isDb
                ? $item->product_variant_id
                : $item['variant_id'],

            'productName' => $isDb
                ? $product?->name ?? '-'
                : $item['product_name'],

            'productSlug' => $isDb
                ? $product?->slug ?? $product?->id
                : $item['product_slug'],

            'price' => $isDb
                ? $product?->price ?? 0
                : $item['price'],

            'qty' => $isDb
                ? $item->quantity
                : $item['quantity'],

            'color' => $isDb
                ? $item->productVariant->color?->name ?? '-'
                : $item['color'],

            'size' => $isDb
                ? $item->productVariant->size?->size ?? '-'
                : $item['size'],

            'thumbnail' => $thumbnail,
        ];
    }

   public function goToCheckout()
{
    $this->cart->startCartCheckout();
    $this->cart->clearBuyNow(); // bersihkan sisa Buy Now yang tidak jadi dipakai

    return $this->redirectRoute('checkout', navigate: true);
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
            'total' => $this->cart->getSubtotal(),
            'count' => $this->cart->getCount(),
        ]);
    }
}