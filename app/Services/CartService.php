<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

class CartService
{
    protected string $sessionKey = 'cart';

    /**
     * Ambil atau buat cart milik user yang sedang login.
     */
    protected function getUserCart(): Cart
    {
        return Cart::firstOrCreate([
            'user_id' => auth()->id(),
        ]);
    }

    public function addItem(int $variantId, int $quantity = 1): void
    {
        $variant = ProductVariant::with([
            'product',
            'color',
            'size',
        ])->findOrFail($variantId);

        if ($variant->stock <= 0) {
            throw new \Exception('Stok produk habis.');
        }

        /*
        |--------------------------------------------------------------------------
        | User Login → Database
        |--------------------------------------------------------------------------
        */

        if (auth()->check()) {

            $cart = $this->getUserCart();

            $cartItem = CartItem::firstOrNew([
                'cart_id' => $cart->id,
                'product_variant_id' => $variantId,
            ]);

            $currentQuantity = $cartItem->exists
                ? $cartItem->quantity
                : 0;

            $cartItem->quantity = min(
                $currentQuantity + $quantity,
                min($variant->stock, 99)
            );

            $cartItem->save();

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Guest → Session
        |--------------------------------------------------------------------------
        */

        $cart = session($this->sessionKey, []);

        $key = 'variant_' . $variantId;

        if (isset($cart[$key])) {

            $cart[$key]['quantity'] = min(
                $cart[$key]['quantity'] + $quantity,
                min($variant->stock, 99)
            );

        } else {

            $cart[$key] = [
                'variant_id' => $variantId,
                'product_id' => $variant->product_id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug ?? $variant->product->id,
                'thumbnail' => $variant->product->thumbnail ?? '',
                'price' => $variant->product->price,
                'color' => $variant->color->name ?? '-',
                'size' => $variant->size->size ?? '-',
                'stock' => $variant->stock,
                'quantity' => min(
                    $quantity,
                    min($variant->stock, 99)
                ),
            ];
        }

        session([
            $this->sessionKey => $cart,
        ]);
    }

    public function updateQuantity(int $variantId, int $quantity): void
    {
        /*
        |--------------------------------------------------------------------------
        | User Login → Database
        |--------------------------------------------------------------------------
        */

        if (auth()->check()) {

            $cart = $this->getUserCart();

            $item = CartItem::where('cart_id', $cart->id)
                ->where('product_variant_id', $variantId)
                ->first();

            if (!$item) {
                return;
            }

            if ($quantity <= 0) {
                $item->delete();
                return;
            }

            $variant = ProductVariant::find($variantId);

            if (!$variant) {
                return;
            }

            $item->update([
                'quantity' => min(
                    $quantity,
                    min($variant->stock, 99)
                ),
            ]);

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Guest → Session
        |--------------------------------------------------------------------------
        */

        $cart = session($this->sessionKey, []);

        $key = 'variant_' . $variantId;

        if ($quantity <= 0) {

            unset($cart[$key]);

        } elseif (isset($cart[$key])) {

            $cart[$key]['quantity'] = min(
                $quantity,
                min($cart[$key]['stock'], 99)
            );
        }

        session([
            $this->sessionKey => $cart,
        ]);
    }

    public function removeItem(int $variantId): void
    {
        /*
        |--------------------------------------------------------------------------
        | User Login → Database
        |--------------------------------------------------------------------------
        */

        if (auth()->check()) {

            $cart = $this->getUserCart();

            CartItem::where('cart_id', $cart->id)
                ->where('product_variant_id', $variantId)
                ->delete();

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Guest → Session
        |--------------------------------------------------------------------------
        */

        $cart = session($this->sessionKey, []);

        unset($cart['variant_' . $variantId]);

        session([
            $this->sessionKey => $cart,
        ]);
    }

    public function getItems(): Collection
    {
        /*
        |--------------------------------------------------------------------------
        | User Login → Database
        |--------------------------------------------------------------------------
        */

        if (auth()->check()) {

            $cart = $this->getUserCart();

            return $cart->items()
                ->with([
                    'productVariant.product',
                    'productVariant.color',
                    'productVariant.size',
                ])
                ->get();
        }

        /*
        |--------------------------------------------------------------------------
        | Guest → Session
        |--------------------------------------------------------------------------
        */

        return collect(
            session($this->sessionKey, [])
        )->values();
    }

    public function getCount(): int
    {
        if (auth()->check()) {

            $cart = $this->getUserCart();

            return (int) $cart->items()
                ->sum('quantity');
        }

        return (int) collect(
            session($this->sessionKey, [])
        )->sum('quantity');
    }

    public function getSubtotal(): int
    {
        if (auth()->check()) {

            $cart = $this->getUserCart();

            return (int) $cart->items()
                ->with('productVariant.product')
                ->get()
                ->sum(function ($item) {
                    return $item->productVariant->product->price
                        * $item->quantity;
                });
        }

        return (int) collect(
            session($this->sessionKey, [])
        )->sum(function ($item) {
            return $item['price'] * $item['quantity'];
        });
    }

    public function clear(): void
    {
        if (auth()->check()) {

            $cart = $this->getUserCart();

            $cart->items()->delete();

            return;
        }

        session()->forget($this->sessionKey);
    }

    /**
     * Pindahkan cart guest dari session ke database
     * setelah user berhasil login.
     */
    public function mergeSessionCartToDatabase(): void
    {
        if (!auth()->check()) {
            return;
        }

        $sessionCart = session(
            $this->sessionKey,
            []
        );

        if (empty($sessionCart)) {
            return;
        }

        $cart = $this->getUserCart();

        foreach ($sessionCart as $item) {

            $variant = ProductVariant::find(
                $item['variant_id']
            );

            if (!$variant || $variant->stock <= 0) {
                continue;
            }

            $cartItem = CartItem::firstOrNew([
                'cart_id' => $cart->id,
                'product_variant_id' => $variant->id,
            ]);

            $currentQuantity = $cartItem->exists
                ? $cartItem->quantity
                : 0;

            $cartItem->quantity = min(
                $currentQuantity + $item['quantity'],
                min($variant->stock, 99)
            );

            $cartItem->save();
        }

        // Setelah berhasil dipindahkan, hapus cart guest
        session()->forget($this->sessionKey);
    }
}