<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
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

    /**
     * Hapus referensi checkout lama jika pesanannya sudah dibayar.
     */
    private function forgetPaidCheckout(): void
    {
        $orderId = session('checkout_pending_order_id');

        if ($orderId && Order::whereKey($orderId)->where('payment_status', 'paid')->exists()) {
            session()->forget('checkout_pending_order_id');
        }
    }

    /**
     * Set item untuk fitur Buy Now.
     */
    public function setBuyNowItem(int $variantId, int $quantity = 1): void
    {
        $this->forgetPaidCheckout();

        $variant = ProductVariant::with([
            'product',
            'product.productImages',
            'color',
            'size',
        ])->findOrFail($variantId);

        if ($variant->stock <= 0) {
            throw new \Exception('Stok produk habis.');
        }

        $quantity = max(1, min($quantity, min($variant->stock, 99)));

        session([
            'buy_now' => [
                'variant_id'   => $variant->id,
                'product_id'   => $variant->product_id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug ?? $variant->product->id,
                'thumbnail'    => $this->resolveVariantImage($variant),
                'price'        => $variant->product->price,
                'sale_price'   => $variant->product->sale_price,
                'is_sale'      => $variant->product->is_sale,
                'color'        => $variant->color->name ?? '-',
                'size'         => $variant->size->size ?? '-',
                'stock'        => $variant->stock,
                'quantity'     => $quantity,
                'set_at'       => now()->toDateTimeString(),
            ],
        ]);

        // Tandai bahwa checkout berasal dari Buy Now.
        $this->startBuyNowCheckout();
    }

    /**
     * Ambil item Buy Now.
     */
    public function getBuyNowItem(): ?array
    {
        $item = session('buy_now');

        if (!$item) {
            return null;
        }

        // Anggap kadaluarsa setelah 15 menit.
        if (
            isset($item['set_at']) &&
            Carbon::parse($item['set_at'])->addMinutes(15)->isPast()
        ) {
            session()->forget('buy_now');

            // Jangan biarkan mode Buy Now tertinggal.
            if ($this->getCheckoutMode() === 'buy_now') {
                $this->startCartCheckout();
            }

            return null;
        }

        return $item;
    }

    /**
     * Hapus item Buy Now dari session.
     */
    public function clearBuyNow(): void
    {
        session()->forget('buy_now');
    }

    /**
     * Tandai checkout berasal dari Cart.
     */
    public function startCartCheckout(): void
    {
        session([
            'checkout_mode' => 'cart',
        ]);
    }

    /**
     * Tandai checkout berasal dari Buy Now.
     */
    public function startBuyNowCheckout(): void
    {
        session([
            'checkout_mode' => 'buy_now',
        ]);
    }

    /**
     * Ambil mode checkout saat ini.
     *
     * Nilai:
     * - cart
     * - buy_now
     */
    public function getCheckoutMode(): string
    {
        return session('checkout_mode', 'cart');
    }

    /**
     * Tambah item ke cart.
     * Database untuk user login, session untuk guest.
     */
    public function addItem(int $variantId, int $quantity = 1): void
    {
        $this->forgetPaidCheckout();

        $variant = ProductVariant::with([
            'product',
            'product.productImages',
            'color',
            'size',
        ])->findOrFail($variantId);

        if ($variant->stock <= 0) {
            throw new \Exception('Stok produk habis.');
        }

        $colorImage = $variant->product->productImages
            ->firstWhere('color_id', $variant->color_id);

        if (auth()->check()) {
            $cart = $this->getUserCart();

            $cartItem = CartItem::firstOrNew([
                'cart_id' => $cart->id,
                'product_variant_id' => $variantId,
            ]);

            $currentQuantity = $cartItem->exists
                ? $cartItem->quantity
                : 0;

            $maxAllowed = min($variant->stock, 99);
            $requestedTotal = $currentQuantity + $quantity;

            if ($requestedTotal > $maxAllowed) {
                $remaining = $maxAllowed - $currentQuantity;

                if ($remaining <= 0) {
                    throw new \Exception(
                        "Kamu sudah mencapai batas stok tersedia ({$maxAllowed}) untuk varian ini."
                    );
                }

                throw new \Exception(
                    "Stok tersisa {$remaining}. Kamu sudah punya {$currentQuantity} di keranjang."
                );
            }

            $cartItem->quantity = $requestedTotal;
            $cartItem->save();

            return;
        }

        // Guest → Session
        $cart = session($this->sessionKey, []);

        $key = 'variant_' . $variantId;

        $currentQuantity = $cart[$key]['quantity'] ?? 0;
        $maxAllowed = min($variant->stock, 99);
        $requestedTotal = $currentQuantity + $quantity;

        if ($requestedTotal > $maxAllowed) {
            $remaining = $maxAllowed - $currentQuantity;

            if ($remaining <= 0) {
                throw new \Exception(
                    "Kamu sudah mencapai batas stok tersedia ({$maxAllowed}) untuk varian ini."
                );
            }

            throw new \Exception(
                "Stok tersisa {$remaining}. Kamu sudah punya {$currentQuantity} di keranjang."
            );
        }

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = $requestedTotal;
        } else {
            $cart[$key] = [
                'variant_id'   => $variantId,
                'product_id'   => $variant->product_id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug ?? $variant->product->id,
                'thumbnail'    => $colorImage?->image
                    ?? $variant->product->thumbnail
                    ?? '',
                'price'        => $variant->product->price,
                'sale_price'   => $variant->product->sale_price,
                'is_sale'      => $variant->product->is_sale,
                'color'        => $variant->color->name ?? '-',
                'size'         => $variant->size->size ?? '-',
                'stock'        => $variant->stock,
                'quantity'     => $requestedTotal,
            ];
        }

        session([
            $this->sessionKey => $cart,
        ]);
    }

    /**
     * Tambah item ke session.
     */
    protected function addItemToSession(
        ProductVariant $variant,
        int $quantity
    ): void {
        $cart = session($this->sessionKey, []);
        $key = 'variant_' . $variant->id;

        if (isset($cart[$key])) {
            $cart[$key]['quantity'] = min(
                $cart[$key]['quantity'] + $quantity,
                min($variant->stock, 99)
            );
        } else {
            $cart[$key] = [
                'variant_id'   => $variant->id,
                'product_id'   => $variant->product_id,
                'product_name' => $variant->product->name,
                'product_slug' => $variant->product->slug ?? $variant->product->id,
                'thumbnail'    => $this->resolveVariantImage($variant),
                'price'        => $variant->product->price,
                'sale_price'   => $variant->product->sale_price,
                'is_sale'      => $variant->product->is_sale,
                'color'        => $variant->color->name ?? '-',
                'size'         => $variant->size->size ?? '-',
                'stock'        => $variant->stock,
                'quantity'     => min(
                    $quantity,
                    min($variant->stock, 99)
                ),
            ];
        }

        session([
            $this->sessionKey => $cart,
        ]);
    }

    /**
     * Cari gambar sesuai warna variant.
     * Fallback ke thumbnail produk.
     */
    protected function resolveVariantImage(ProductVariant $variant): string
    {
        $colorImage = $variant->product->productImages
            ->firstWhere('color_id', $variant->color_id);

        return $colorImage->image
            ?? ($variant->product->thumbnail ?? '');
    }

    /**
     * Update quantity item di cart.
     */
    public function updateQuantity(
        int $variantId,
        int $quantity
    ): void {
        if (auth()->check()) {
            $this->updateQuantityInDatabase(
                $variantId,
                $quantity
            );

            return;
        }

        $this->updateQuantityInSession(
            $variantId,
            $quantity
        );
    }

    /**
     * Update quantity cart database.
     */
    protected function updateQuantityInDatabase(
        int $variantId,
        int $quantity
    ): void {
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
    }

    /**
     * Update quantity cart session.
     */
    protected function updateQuantityInSession(
        int $variantId,
        int $quantity
    ): void {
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

    /**
     * Hapus item dari cart.
     */
    public function removeItem(int $variantId): void
    {
        if (auth()->check()) {
            $cart = $this->getUserCart();

            CartItem::where('cart_id', $cart->id)
                ->where('product_variant_id', $variantId)
                ->delete();

            return;
        }

        $cart = session($this->sessionKey, []);

        unset($cart['variant_' . $variantId]);

        session([
            $this->sessionKey => $cart,
        ]);
    }

    /**
     * Ambil semua item di cart.
     */
    public function getItems(): Collection
    {
        if (auth()->check()) {
            $cart = $this->getUserCart();

            return $cart->items()
                ->with([
                    'productVariant.product.productImages',
                    'productVariant.color',
                    'productVariant.size',
                ])
                ->get();
        }

        return collect(
            session($this->sessionKey, [])
        )->values();
    }

    /**
     * Hitung total jumlah item.
     * Untuk badge cart counter.
     */
    public function getCount(): int
    {
        if (auth()->check()) {
            return (int) $this->getUserCart()
                ->items()
                ->sum('quantity');
        }

        return (int) collect(
            session($this->sessionKey, [])
        )->sum('quantity');
    }

    /**
     * Hitung subtotal harga seluruh item di cart.
     */
    public function getSubtotal(): int
    {
        if (auth()->check()) {
            return (int) $this->getUserCart()
                ->items()
                ->with('productVariant.product')
                ->get()
                ->sum(function ($item) {
                    $product = $item->productVariant->product;
                    $price = $product->is_sale && $product->sale_price
                        ? (int) $product->sale_price
                        : (int) $product->price;

                    return $price * (int) $item->quantity;
                });
        }

        return (int) collect(
            session($this->sessionKey, [])
        )->sum(
            fn ($item) =>
                (!empty($item['is_sale']) && !empty($item['sale_price'])
                    ? (int) $item['sale_price']
                    : (int) $item['price']) * (int) $item['quantity']
        );
    }

    /**
     * Kosongkan cart.
     */
    public function clear(): void
    {
        if (auth()->check()) {
            $this->getUserCart()
                ->items()
                ->delete();

            return;
        }

        session()->forget($this->sessionKey);
    }

    /**
     * Pindahkan cart guest dari session ke database
     * setelah user login.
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

        session()->forget($this->sessionKey);
    }
}