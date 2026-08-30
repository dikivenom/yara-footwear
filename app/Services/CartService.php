<?php

namespace App\Services;

use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    protected string $sessionKey = 'cart';

    public function addItem(int $variantId, int $quantity = 1): void
    {
        $variant = ProductVariant::with(['product', 'color', 'size'])->findOrFail($variantId);

        if ($variant->stock <= 0) {
            throw new \Exception('Stok produk habis.');
        }

        $cart = session($this->sessionKey, []);
        $key  = 'variant_' . $variantId;

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min($cart[$key]['quantity'] + $quantity, 99);
        } else {
            $cart[$key] = [
                'variant_id'   => $variantId,
                'product_id'   => $variant->product_id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug ?? $variant->product->id,
                'thumbnail'    => $variant->product->thumbnail ?? '',
                'price'        => $variant->product->price,
                'color'        => $variant->color->name ?? '-',
                'size'         => $variant->size->size ?? '-',
                'stock'        => $variant->stock,
                'quantity'     => $quantity,
            ];
        }

        session([$this->sessionKey => $cart]);
    }

    public function updateQuantity(int $variantId, int $quantity): void
    {
        $cart = session($this->sessionKey, []);
        $key  = 'variant_' . $variantId;

        if ($quantity <= 0) {
            unset($cart[$key]);
        } elseif (isset($cart[$key])) {
            $cart[$key]['quantity'] = min($quantity, 99);
        }

        session([$this->sessionKey => $cart]);
    }

    public function removeItem(int $variantId): void
    {
        $cart = session($this->sessionKey, []);
        unset($cart['variant_' . $variantId]);
        session([$this->sessionKey => $cart]);
    }

    public function getItems(): Collection
    {
        return collect(session($this->sessionKey, []))->values();
    }

    public function getCount(): int
    {
        return collect(session($this->sessionKey, []))->sum('quantity');
    }

    public function getSubtotal(): int
    {
        return collect(session($this->sessionKey, []))->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });
    }

    public function clear(): void
    {
        session()->forget($this->sessionKey);
    }
}