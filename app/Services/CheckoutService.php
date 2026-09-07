<?php

namespace App\Services;

use App\Exceptions\StockUnavailableException;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    protected const RESERVATION_MINUTES = 15;

    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Validasi promo code dan hitung diskon.
     */
    public function applyPromoCode(string $code, int $subtotal): array
    {
        $promo = PromoCode::where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$promo) {
            throw new \Exception('Kode promo tidak ditemukan atau tidak aktif.');
        }

        if ($promo->start_date && now()->lt($promo->start_date)) {
            throw new \Exception('Kode promo belum berlaku.');
        }

        if ($promo->end_date && now()->gt($promo->end_date)) {
            throw new \Exception('Kode promo sudah kadaluarsa.');
        }

        if ($promo->min_order && $subtotal < $promo->min_order) {
            throw new \Exception(
                'Minimum order Rp ' .
                number_format($promo->min_order, 0, ',', '.') .
                ' untuk menggunakan promo ini.'
            );
        }

        if ($promo->max_usage && $promo->used_count >= $promo->max_usage) {
            throw new \Exception('Kode promo sudah habis digunakan.');
        }

        $discount = 0;

        if ($promo->discount_type === 'percentage') {
            $discount = (int) ($subtotal * $promo->discount_value / 100);
        } else {
            $discount = min(
                (int) $promo->discount_value,
                $subtotal
            );
        }

        return [
            'promo' => $promo,
            'discount' => $discount,
        ];
    }

    /**
     * Hitung total pesanan.
     */
    public function calculateTotals(
        int $subtotal,
        int $deliveryFee,
        int $discount
    ): array {
        $grandTotal = max(
            0,
            $subtotal + $deliveryFee - $discount
        );

        return [
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'discount' => $discount,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Validasi stok TANPA lock.
     *
     * Dipakai untuk memberikan feedback cepat
     * sebelum masuk ke transaction.
     */
    public function validateStock($cartItems): array
    {
        $issues = [];

        foreach ($cartItems as $item) {
            $isDb = Auth::check() && !is_array($item);

            $variantId = $isDb
                ? $item->product_variant_id
                : $item['variant_id'];

            $quantity = $item->quantity ?? $item['quantity'];

            $variant = ProductVariant::find($variantId);

            if (!$variant || $variant->stock < $quantity) {
                $name = $isDb
                    ? ($item->productVariant->product->name ?? 'Produk')
                    : ($item['product_name'] ?? 'Produk');

                $issues[] = [
                    'variant_id' => $variantId,
                    'name' => $name,
                    'requested' => $quantity,
                    'available' => $variant->stock ?? 0,
                ];
            }
        }

        return [
            'valid' => empty($issues),
            'issues' => $issues,
        ];
    }

    /**
     * Buat order dari Cart atau Buy Now.
     *
     * Buy Now tidak dimasukkan ke Cart.
     *
     * @param bool $isBuyNow
     */
    public function createOrder(
        array $customerData,
        int $deliveryFee,
        int $discount,
        ?int $promoCodeId,
        bool $isBuyNow = false
    ): Order {
        /*
         * Tentukan sumber item:
         *
         * Buy Now
         * → session buy_now
         *
         * Checkout biasa
         * → Cart
         */
        if ($isBuyNow) {
            $buyNowItem = $this->cartService->getBuyNowItem();

            $cartItems = $buyNowItem
                ? collect([$buyNowItem])
                : collect();
        } else {
            $cartItems = $this->cartService->getItems();
        }

        if ($cartItems->isEmpty()) {
            throw new \Exception(
                $isBuyNow
                    ? 'Produk untuk pembelian langsung tidak ditemukan.'
                    : 'Keranjang kosong.'
            );
        }

        return DB::transaction(function () use (
            $customerData,
            $deliveryFee,
            $discount,
            $promoCodeId,
            $cartItems
        ) {
            /*
             * Normalisasi item menjadi:
             *
             * variant_id
             * quantity
             */
            $itemsData = $cartItems
                ->map(function ($item) {
                    $isDb = Auth::check() && !is_array($item);

                    return [
                        'variant_id' => $isDb
                            ? $item->product_variant_id
                            : $item['variant_id'],

                        'quantity' => $isDb
                            ? $item->quantity
                            : $item['quantity'],
                    ];
                })
                ->sortBy('variant_id')
                ->values();

            $variantIds = $itemsData
                ->pluck('variant_id')
                ->unique()
                ->values();

            /*
             * LOCK semua ProductVariant yang akan diproses.
             *
             * orderBy(id) membantu mencegah deadlock
             * ketika beberapa checkout terjadi bersamaan.
             */
            $lockedVariants = ProductVariant::whereIn(
                'id',
                $variantIds
            )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /*
             * Validasi stok FINAL setelah row berhasil
             * di-lock.
             */
            $shortages = [];

            foreach ($itemsData as $line) {
                $variant = $lockedVariants->get(
                    $line['variant_id']
                );

                if (
                    !$variant ||
                    $variant->stock < $line['quantity']
                ) {
                    $shortages[] = [
                        'variant_id' => $line['variant_id'],
                        'requested' => $line['quantity'],
                        'available' => $variant->stock ?? 0,
                    ];
                }
            }

            if (!empty($shortages)) {
                throw new StockUnavailableException(
                    'Stok produk berubah. Silakan sesuaikan jumlah pesanan.',
                    $shortages
                );
            }

            /*
             * Hitung subtotal dari ITEM YANG BENAR-BENAR
             * akan dibuat menjadi Order.
             *
             * Ini penting supaya Buy Now tidak mengambil
             * subtotal dari Cart biasa.
             */
            $subtotal = $this->calculateItemsSubtotal(
                $cartItems
            );

            $totals = $this->calculateTotals(
                $subtotal,
                $deliveryFee,
                $discount
            );

            /*
             * Buat Order.
             */
            $order = Order::create([
                'user_id' => Auth::id(),

                'promo_code_id' => $promoCodeId,

                'order_code' => Order::generateOrderCode(),

                'name' => $customerData['name'],

                'phone' => $customerData['phone'],

                'email' => $customerData['email'],

                'address' => $customerData['address'],

                'city' => $customerData['city'],

                'post_code' => $customerData['post_code'],

                'subtotal' => $totals['subtotal'],

                'delivery_fee' => $totals['delivery_fee'],

                'discount' => $totals['discount'],

                'grand_total' => $totals['grand_total'],

                'status' => Order::STATUS_PENDING,

                'payment_status' => 'pending',

                /*
                 * Reservation berlaku selama 15 menit.
                 */
                'expires_at' => now()->addMinutes(
                    self::RESERVATION_MINUTES
                ),
            ]);

            /*
             * Buat OrderDetail dan reserve stok.
             */
            $this->createOrderDetails(
                $order,
                $cartItems,
                $lockedVariants
            );

            /*
             * Catat penggunaan promo.
             */
            if ($promoCodeId) {
                PromoCode::where('id', $promoCodeId)
                    ->increment('used_count');
            }

            /*
             * Jangan kosongkan Cart di sini.
             *
             * Cart baru dikosongkan setelah pembayaran
             * berhasil melalui webhook Midtrans.
             *
             * Buy Now juga tidak perlu clear cart karena
             * memang tidak pernah masuk ke Cart.
             */

            return $order;
        });
    }

    /**
     * Hitung subtotal berdasarkan item yang akan dibeli.
     *
     * Mendukung:
     * - Cart database
     * - Cart session guest
     * - Buy Now
     */
    protected function calculateItemsSubtotal($items): int
    {
        return (int) $items->sum(function ($item) {
            $isDb = Auth::check() && !is_array($item);

            if ($isDb) {
                $product = $item->productVariant->product;

                $price = $product->is_sale && $product->sale_price
                    ? (int) $product->sale_price
                    : (int) $product->price;

                return $price * (int) $item->quantity;
            }

            $price = !empty($item['is_sale'])
                && !empty($item['sale_price'])
                ? (int) $item['sale_price']
                : (int) $item['price'];

            return $price * (int) $item['quantity'];
        });
    }

    /**
     * Buat OrderDetail dan reserve stok.
     *
     * ProductVariant sudah di-lock oleh createOrder().
     */
    protected function createOrderDetails(
        Order $order,
        $cartItems,
        $lockedVariants
    ): void {
        foreach ($cartItems as $item) {
            $isDb = Auth::check() && !is_array($item);

            $variantId = $isDb
                ? $item->product_variant_id
                : $item['variant_id'];

            $quantity = $isDb
                ? $item->quantity
                : $item['quantity'];

            $variant = $lockedVariants->get($variantId);

            if (!$variant) {
                throw new \Exception(
                    'Variant produk tidak ditemukan.'
                );
            }

            /*
             * Product.
             */
            $product = $variant->product;

            $productId = $isDb
                ? $item->productVariant->product_id
                : $item['product_id'];

            /*
             * Gunakan harga sale jika sedang sale.
             */
            if ($isDb) {
                $price = $product->is_sale && $product->sale_price
                    ? (int) $product->sale_price
                    : (int) $product->price;
            } else {
                $price = !empty($item['is_sale'])
                    && !empty($item['sale_price'])
                    ? (int) $item['sale_price']
                    : (int) $item['price'];
            }

            /*
             * Buat detail order.
             */
            $order->orderDetails()->create([
                'product_id' => $productId,

                'product_variant_id' => $variantId,

                'quantity' => $quantity,

                'price' => $price,

                'subtotal' => $price * $quantity,
            ]);

            /*
             * Reserve stok.
             *
             * ProductVariant sudah di-lock sehingga
             * aman dari race condition.
             */
            ProductVariant::where('id', $variantId)
                ->decrement('stock', $quantity);
        }
    }

    /**
     * Lepas reservation stok untuk order
     * yang expired / cancelled / gagal bayar.
     */
    public function releaseReservation(Order $order): void
    {
        DB::transaction(function () use ($order) {
            /*
             * Lock Order agar proses release tidak
             * dijalankan dua kali secara bersamaan.
             */
            $lockedOrder = Order::where('id', $order->id)
                ->lockForUpdate()
                ->first();

            if (
                !$lockedOrder ||
                $lockedOrder->status !== Order::STATUS_PENDING
            ) {
                /*
                 * Sudah diproses proses lain.
                 */
                return;
            }

            /*
             * Ambil detail order.
             */
            $lockedOrder->load('orderDetails');

            foreach ($lockedOrder->orderDetails as $detail) {
                ProductVariant::where(
                    'id',
                    $detail->product_variant_id
                )->increment(
                    'stock',
                    $detail->quantity
                );
            }

            /*
             * Tandai order expired.
             */
            $lockedOrder->update([
                'status' => Order::STATUS_EXPIRED,

                'payment_status' => 'expired',
            ]);
        });
    }
}