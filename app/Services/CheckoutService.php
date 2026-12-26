<?php

namespace App\Services;

use App\Exceptions\StockUnavailableException;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    // Menentukan durasi penahanan stok order pending sebelum expired.
    protected const RESERVATION_MINUTES = 30;

    public function __construct(
        protected CartService $cartService
    ) {}

    // === PROMO CODE ===

    // Validasi kode promo dan hitung diskon produk + ongkir secara terpisah.
    public function applyPromoCode(string $code, int $productSubtotal, int $shippingCost = 0): array
    {
        $promo = PromoCode::where('code', $code)->first();

        if (!$promo) {
            throw new \Exception('Kode promo tidak ditemukan.');
        }

        if ($promo->start_date && now()->lt($promo->start_date)) {
            throw new \Exception('Kode promo belum berlaku.');
        }

        if ($promo->end_date && now()->gt($promo->end_date)) {
            throw new \Exception('Kode promo sudah kadaluwarsa.');
        }

        if ($promo->min_order && $productSubtotal < $promo->min_order) {
            throw new \Exception(
                'Minimum order Rp ' . number_format($promo->min_order, 0, ',', '.') . ' untuk menggunakan promo ini.'
            );
        }

        if ($promo->max_usage && $promo->used_count >= $promo->max_usage) {
            throw new \Exception('Kode promo sudah habis digunakan.');
        }

        $productDiscount = $this->calculateProductDiscount($promo, $productSubtotal);
        $shippingDiscount = $this->calculateShippingDiscount($promo, $shippingCost);

        // Voucher ongkir butuh ongkir aktual sebagai dasar hitung — kalau
        // belum pilih pengiriman, beri pesan spesifik, bukan generik.
        if ($productDiscount === 0 && $shippingDiscount === 0) {
            if ($promo->discount_target === 'shipping' && $shippingCost <= 0) {
                throw new \Exception('Pilih metode pengiriman terlebih dahulu sebelum menggunakan voucher ongkir ini.');
            }

            throw new \Exception('Kode promo ini tidak memberikan potongan untuk pesanan ini.');
        }

        return [
            'promo' => $promo,
            'product_discount' => $productDiscount,
            'shipping_discount' => $shippingDiscount,
            // "Gratis ongkir" hanya true kalau diskon benar-benar menutup SELURUH ongkir
            // (bisa false meski tipe kuponnya 'free' kalau kena cap max_shipping_discount).
            'is_free_shipping' => $promo->discount_target === 'shipping'
                && $promo->shipping_discount_type === 'free'
                && $shippingDiscount >= $shippingCost,
        ];
    }

    // Hitung potongan produk. Fixed di-cap ke subtotal supaya tidak minus.
    protected function calculateProductDiscount(PromoCode $promo, int $productSubtotal): int
    {
        if ($promo->discount_target !== 'product') {
            return 0;
        }

        if (!$promo->product_discount_type || !$promo->product_discount_value) {
            return 0;
        }

        if ($promo->product_discount_type === 'percentage') {
            return (int) ($productSubtotal * $promo->product_discount_value / 100);
        }

        return (int) min($promo->product_discount_value, $productSubtotal);
    }

    // Hitung potongan ongkir. Di-cap dua lapis: batas subsidi seller
    // (max_shipping_discount) lalu ongkir aktual — supaya seller tidak
    // pernah menanggung lebih dari yang dia set, walau kupon "free" 100%.
    protected function calculateShippingDiscount(PromoCode $promo, int $shippingCost): int
    {
        if ($promo->discount_target !== 'shipping') {
            return 0;
        }

        if (!$promo->shipping_discount_type || $shippingCost <= 0) {
            return 0;
        }

        $rawDiscount = match ($promo->shipping_discount_type) {
            'free' => $shippingCost,
            'percentage' => $shippingCost * $promo->shipping_discount_value / 100,
            'fixed' => (float) $promo->shipping_discount_value,
            default => 0,
        };

        if ($promo->max_shipping_discount) {
            $rawDiscount = min($rawDiscount, $promo->max_shipping_discount);
        }

        return (int) min($rawDiscount, $shippingCost);
    }

    // === TOTALS & STOCK ===

    // Gabungkan subtotal + ongkir - diskon jadi grand total. Tidak pernah negatif.
    public function calculateTotals(int $subtotal, int $deliveryFee, int $discount): array
    {
        $grandTotal = max(0, $subtotal + $deliveryFee - $discount);

        return [
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'discount' => $discount,
            'grand_total' => $grandTotal,
        ];
    }

    // Cek stok cepat TANPA lock — untuk feedback awal sebelum masuk transaction.
    // Validasi final (dengan lock) tetap dilakukan ulang di createOrder().
    public function validateStock($cartItems): array
    {
        $issues = [];

        foreach ($cartItems as $item) {
            $isDb = Auth::check() && !is_array($item);

            $variantId = $isDb ? $item->product_variant_id : $item['variant_id'];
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

    // === ORDER CREATION ===

    // Buat order dari Cart atau Buy Now (Buy Now tidak pernah masuk Cart).
    // Stok di-lock & divalidasi ulang di dalam transaction untuk cegah race condition.
    public function createOrder(
        array $customerData,
        int $deliveryFee,
        int $discount,
        ?int $promoCodeId,
        bool $isBuyNow = false
    ): Order {
        // Lock atomic per-user — mencegah dua request checkout paralel
        // (double-click, network retry) membuat dua Order dari satu cart.
        $lockKey = 'checkout-lock:' . (Auth::id() ?? request()->ip());
        $lock = Cache::lock($lockKey, 15); // auto-release maksimal 15 detik

        if (!$lock->get()) {
            throw new \Exception('Checkout sedang diproses, mohon tunggu sebentar.');
        }

        try {
            $pending = Order::pending()
                ->where('user_id', Auth::id())
                ->where('expires_at', '>', now())
                ->count();

            if ($pending >= 3) {
                throw new \Exception('Kamu masih punya 3 pesanan menunggu pembayaran. Selesaikan atau tunggu hingga kedaluwarsa.');
            }

            if ($isBuyNow) {
                $buyNowItem = $this->cartService->getBuyNowItem();
                $cartItems = $buyNowItem ? collect([$buyNowItem]) : collect();
            } else {
                $cartItems = $this->cartService->getItems();
            }

            if ($cartItems->isEmpty()) {
                throw new \Exception(
                    $isBuyNow ? 'Produk untuk pembelian langsung tidak ditemukan.' : 'Keranjang kosong.'
                );
            }

            return DB::transaction(function () use ($customerData, $deliveryFee, $discount, $promoCodeId, $cartItems) {
            // Normalisasi item jadi variant_id + quantity, urut by id untuk cegah deadlock.
            $itemsData = $cartItems
                ->map(fn ($item) => [
                    'variant_id' => (Auth::check() && !is_array($item)) ? $item->product_variant_id : $item['variant_id'],
                    'quantity' => (Auth::check() && !is_array($item)) ? $item->quantity : $item['quantity'],
                ])
                ->sortBy('variant_id')
                ->values();

            $variantIds = $itemsData->pluck('variant_id')->unique()->values();

            // Lock semua variant yang terlibat sebelum validasi stok final.
            $lockedVariants = ProductVariant::whereIn('id', $variantIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $shortages = [];

            foreach ($itemsData as $line) {
                $variant = $lockedVariants->get($line['variant_id']);

                if (!$variant || $variant->stock < $line['quantity']) {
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

            // Subtotal dihitung dari item yang BENAR-BENAR akan jadi order
            // (bukan dari Cart service lagi), supaya Buy Now tidak salah ambil data Cart.
            $subtotal = $this->calculateItemsSubtotal($cartItems);
            $totals = $this->calculateTotals($subtotal, $deliveryFee, $discount);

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
                'destination_area_id' => $customerData['destination_area_id'] ?? null,
                'destination_latitude' => $customerData['destination_latitude'] ?? null,
                'destination_longitude' => $customerData['destination_longitude'] ?? null,
                'courier' => $customerData['courier'] ?? null,
                'shipping_service' => $customerData['shipping_service'] ?? null,
                'subtotal' => $totals['subtotal'],
                'delivery_fee' => $totals['delivery_fee'],
                'discount' => $totals['discount'],
                'grand_total' => $totals['grand_total'],
                'status' => Order::STATUS_PENDING,
                'payment_status' => 'pending',
                'expires_at' => now()->addMinutes(self::RESERVATION_MINUTES),
            ]);

            $this->createOrderDetails($order, $cartItems, $lockedVariants);

            if ($promoCodeId) {
                PromoCode::where('id', $promoCodeId)->increment('used_count');
            }

            // Cart TIDAK dikosongkan di sini — baru dikosongkan setelah
            // pembayaran sukses lewat webhook Midtrans. Buy Now juga tidak
            // perlu clear cart karena memang tidak pernah masuk Cart.

                return $order;
            });
        } finally {
            $lock->release();
        }
    }

    // Hitung subtotal dari item aktual (Cart DB, Cart session guest, atau Buy Now).
    protected function calculateItemsSubtotal($items): int
    {
        return (int) $items->sum(function ($item) {
            $isDb = Auth::check() && !is_array($item);

            if ($isDb) {
                $product = $item->productVariant->product;
                $price = $product->is_sale && $product->sale_price ? (int) $product->sale_price : (int) $product->price;

                return $price * (int) $item->quantity;
            }

            $price = !empty($item['is_sale']) && !empty($item['sale_price']) ? (int) $item['sale_price'] : (int) $item['price'];

            return $price * (int) $item['quantity'];
        });
    }

    // Buat OrderDetail per item + reserve stok. Variant sudah di-lock oleh createOrder().
    protected function createOrderDetails(Order $order, $cartItems, $lockedVariants): void
    {
        foreach ($cartItems as $item) {
            $isDb = Auth::check() && !is_array($item);

            $variantId = $isDb ? $item->product_variant_id : $item['variant_id'];
            $quantity = $isDb ? $item->quantity : $item['quantity'];

            $variant = $lockedVariants->get($variantId);

            if (!$variant) {
                throw new \Exception('Variant produk tidak ditemukan.');
            }

            $product = $variant->product;
            $productId = $isDb ? $item->productVariant->product_id : $item['product_id'];

            // Pakai harga sale kalau sedang sale.
            if ($isDb) {
                $price = $product->is_sale && $product->sale_price ? (int) $product->sale_price : (int) $product->price;
            } else {
                $price = !empty($item['is_sale']) && !empty($item['sale_price']) ? (int) $item['sale_price'] : (int) $item['price'];
            }

            $order->orderDetails()->create([
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'quantity' => $quantity,
                'price' => $price,
                'subtotal' => $price * $quantity,
            ]);

            // Aman dari race condition karena variant sudah di-lock di atas.
            ProductVariant::where('id', $variantId)->decrement('stock', $quantity);
        }
    }

    // === RESERVATION RELEASE ===

    // Lepas reservasi stok untuk order yang expired/cancelled/gagal bayar.
  public function releaseReservation(
    Order $order,
    string $status = Order::STATUS_EXPIRED,
    string $paymentStatus = 'expired',
): void {
    DB::transaction(function () use ($order, $status, $paymentStatus) {
        $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();

        if (! $lockedOrder || $lockedOrder->status !== Order::STATUS_PENDING) {
            return;
        }

        $lockedOrder->load('orderDetails');

        foreach ($lockedOrder->orderDetails as $detail) {
            ProductVariant::where('id', $detail->product_variant_id)
                ->increment('stock', $detail->quantity);
        }

        if ($lockedOrder->promo_code_id) {
            PromoCode::where('id', $lockedOrder->promo_code_id)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }

        $lockedOrder->update(['status' => $status, 'payment_status' => $paymentStatus]);
    });
}
}