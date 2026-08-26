<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CartService
{
    /**
     * Tambah item ke cart
     */
    public function addItem(int $variantId, int $quantity = 1): array
    {
        $variant = ProductVariant::with(['product', 'color', 'size'])->findOrFail($variantId);

        if ($variant->stock <= 0) {
            throw new \Exception('Stok produk habis.');
        }

        if (Auth::check()) {
            $this->addToDatabase($variantId, $quantity);
            return []; // user login tidak perlu return data
        }

        // Guest: return data untuk localStorage
        return [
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

    /**
     * Update quantity item
     */
    public function updateQuantity(int $variantId, int $quantity): void
    {
        if ($quantity <= 0) {
            $this->removeItem($variantId);
            return;
        }

        if (Auth::check()) {
            $cart = $this->getUserCart();
            $cart->cartItems()
                ->where('product_variant_id', $variantId)
                ->update(['quantity' => min($quantity, 99)]);
        } else {
            $cart    = session('cart', []);
            $key     = 'variant_' . $variantId;

            if (isset($cart[$key])) {
                $cart[$key]['quantity'] = min($quantity, 99);
                session(['cart' => $cart]);
            }
        }
    }

    /**
     * Hapus item dari cart
     */
    public function removeItem(int $variantId): void
    {
        if (Auth::check()) {
            $cart = $this->getUserCart();
            $cart->cartItems()
                ->where('product_variant_id', $variantId)
                ->delete();
        } else {
            $cart = session('cart', []);
            unset($cart['variant_' . $variantId]);
            session(['cart' => $cart]);
        }
    }

    /**
     * Ambil semua item cart
     */
    public function getItems(): Collection
    {
        if (Auth::check()) {
            return $this->getUserCart()
                ->cartItems()
                ->with([
                    'productVariant.product.category',
                    'productVariant.color',
                    'productVariant.size',
                    'productVariant.product' => fn($q) => $q->select('id', 'name', 'price', 'thumbnail', 'slug'),
                ])
                ->get();
        }

        return $this->getSessionItems();
    }

    /**
     * Hitung total item (untuk badge navbar)
     */
    public function getCount(): int
    {
        if (Auth::check()) {
            return $this->getUserCart()
                ->cartItems()
                ->sum('quantity');
        }

        return collect(session('cart', []))->sum('quantity');
    }

    /**
     * Hitung subtotal
     */
    public function getSubtotal(): int
    {
        if (Auth::check()) {
            return $this->getItems()->sum(function ($item) {
                return $item->productVariant->product->price * $item->quantity;
            });
        }

        // Guest — ambil dari session langsung
        return collect(session('cart', []))->sum(function ($item) {
            $price    = $item['price'] ?? 0;
            $quantity = $item['quantity'] ?? 1;
            return $price * $quantity;
        });
    }
    /**
     * Sync cart session ke database saat user login
     */
    public function syncSessionToDatabase(): void
    {
        $sessionCart = session('cart', []);

        if (empty($sessionCart)) return;

        $cart = $this->getUserCart();

        foreach ($sessionCart as $key => $item) {
            $variantId = $item['variant_id'];
            $existing  = $cart->cartItems()
                ->where('product_variant_id', $variantId)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => min($existing->quantity + $item['quantity'], 99),
                ]);
            } else {
                $cart->cartItems()->create([
                    'product_variant_id' => $variantId,
                    'quantity'           => $item['quantity'],
                ]);
            }
        }

        session()->forget('cart');
    }

    /**
     * Kosongkan cart
     */
    public function clear(): void
    {
        if (Auth::check()) {
            $this->getUserCart()->cartItems()->delete();
        } else {
            session()->forget('cart');
        }
    }

    // ─── Private Helpers ───────────────────────────────────────

    private function getUserCart(): Cart
    {
        return Cart::firstOrCreate(['user_id' => Auth::id()]);
    }

    private function addToDatabase(int $variantId, int $quantity): void
    {
        $cart     = $this->getUserCart();
        $existing = $cart->cartItems()
            ->where('product_variant_id', $variantId)
            ->first();

        if ($existing) {
            $existing->update([
                'quantity' => min($existing->quantity + $quantity, 99),
            ]);
        } else {
            $cart->cartItems()->create([
                'product_variant_id' => $variantId,
                'quantity'           => $quantity,
            ]);
        }
    }

    protected function addToSession(int $variantId, int $quantity): void
    {
        $cart    = session('cart', []);
        $key     = 'variant_' . $variantId;
        $variant = ProductVariant::with(['product', 'color', 'size'])->find($variantId);

        if (!$variant || !$variant->product) return;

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

        session(['cart' => $cart]);
    }

    private function getSessionItems(): Collection
    {
        return collect(session('cart', []))->values();
    }

    public function syncItem(int $variantId, int $quantity): void
    {
        $this->addToDatabase($variantId, $quantity);
    }
public function replaceWithLocalCart(array $items): void
{
    if (!Auth::check()) return;

    $cart = Cart::firstOrCreate(['user_id' => Auth::id()]);

    $cart->cartItems()->delete();

    foreach ($items as $item) {
        $variantId = $item['variant_id'] ?? null;
        $quantity  = $item['quantity'] ?? 1;

        if (!$variantId) continue;

        $variant = \App\Models\ProductVariant::find($variantId);
        if (!$variant) continue;

        try {
            $cart->cartItems()->create([
                'product_variant_id' => $variantId,
                'quantity'           => min((int) $quantity, 99),
            ]);
        } catch (\Exception $e) {
            Log::error('replaceWithLocalCart error', [
                'variant_id' => $variantId,
                'error'      => $e->getMessage(),
            ]);
        }
    }
}

    public function syncLocalCartToDatabase(array $items): void
    {

        if (empty($items) || !Auth::check()) return;

        $cart = $this->getUserCart();

        foreach ($items as $item) {
            $variantId = $item['variant_id'] ?? null;
            $quantity  = $item['quantity'] ?? 1;

            if (!$variantId) continue;

            $existing = $cart->cartItems()
                ->where('product_variant_id', $variantId)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => min($existing->quantity + $quantity, 99),
                ]);
            } else {
                $cart->cartItems()->create([
                    'product_variant_id' => $variantId,
                    'quantity'           => $quantity,
                ]);
            }
        }

        session()->forget('cart');
    }
}
