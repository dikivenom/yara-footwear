<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\PromoCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function __construct(
        protected CartService $cartService
    ) {}

    /**
     * Validasi promo code dan hitung diskon
     */
    public function applyPromoCode(string $code, int $subtotal): array
    {
        $promo = PromoCode::where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$promo) {
            throw new \Exception('Kode promo tidak ditemukan atau tidak aktif.');
        }

        // Validasi tanggal start
        if ($promo->start_date && now()->lt($promo->start_date)) {
            throw new \Exception('Kode promo belum berlaku.');
        }

        // Validasi tanggal end
        if ($promo->end_date && now()->gt($promo->end_date)) {
            throw new \Exception('Kode promo sudah kadaluarsa.');
        }

        // Validasi minimum order
        if ($promo->min_order && $subtotal < $promo->min_order) {
            throw new \Exception('Minimum order Rp ' . number_format($promo->min_order, 0, ',', '.') . ' untuk menggunakan promo ini.');
        }

        // Validasi usage limit
        if ($promo->max_usage && $promo->used_count >= $promo->max_usage) {
            throw new \Exception('Kode promo sudah habis digunakan.');
        }

        // Hitung diskon — pakai field yang benar
        $discount = 0;
        if ($promo->discount_type === 'percentage') {
            $discount = (int) ($subtotal * $promo->discount_value / 100);
        } else {
            // fixed
            $discount = min((int) $promo->discount_value, $subtotal);
        }

        return [
            'promo'    => $promo,
            'discount' => $discount,
        ];
    }

    /**
     * Hitung total pesanan
     */
    public function calculateTotals(int $subtotal, int $deliveryFee, int $discount): array
    {
        $grandTotal = max(0, $subtotal + $deliveryFee - $discount);

        return [
            'subtotal'     => $subtotal,
            'delivery_fee' => $deliveryFee,
            'discount'     => $discount,
            'grand_total'  => $grandTotal,
        ];
    }

    /**
     * Buat order dari cart
     */
    public function createOrder(array $customerData, int $deliveryFee, int $discount, ?int $promoCodeId): Order
    {
        $cartItems = $this->cartService->getItems();

        if ($cartItems->isEmpty()) {
            throw new \Exception('Keranjang kosong.');
        }

        // Validasi stok semua item
        $this->validateStock($cartItems);

        $subtotal   = $this->cartService->getSubtotal();
        $totals     = $this->calculateTotals($subtotal, $deliveryFee, $discount);

        return DB::transaction(function () use ($customerData, $totals, $promoCodeId, $cartItems) {
            // Buat order
            $order = Order::create([
                'user_id'       => Auth::id(),
                'promo_code_id' => $promoCodeId,
                'order_code'    => Order::generateOrderCode(),
                'name'          => $customerData['name'],
                'phone'         => $customerData['phone'],
                'email'         => $customerData['email'],
                'address'       => $customerData['address'],
                'city'          => $customerData['city'],
                'post_code'     => $customerData['post_code'],
                'subtotal'      => $totals['subtotal'],
                'delivery_fee'  => $totals['delivery_fee'],
                'discount'      => $totals['discount'],
                'grand_total'   => $totals['grand_total'],
                'status'        => 'pending',
                'payment_status' => 'pending',
            ]);

            // Buat order details
            $this->createOrderDetails($order, $cartItems);

            // Increment promo usage
            if ($promoCodeId) {
                PromoCode::where('id', $promoCodeId)->increment('used_count');
            }

            // Kosongkan cart
            $this->cartService->clear();

            return $order;
        });
    }

    /**
     * Validasi stok sebelum checkout
     */
    protected function validateStock($cartItems): void
    {
        foreach ($cartItems as $item) {
            $variantId = Auth::check()
                ? $item->product_variant_id
                : $item['variant_id'];

            $quantity = Auth::check()
                ? $item->quantity
                : $item['quantity'];

            $variant = ProductVariant::find($variantId);

            if (!$variant || $variant->stock < $quantity) {
                $name = Auth::check()
                    ? $item->productVariant->product->name
                    : $item['product_name'];

                throw new \Exception("Stok {$name} tidak mencukupi.");
            }
        }
    }

    /**
     * Buat order details dari cart items
     */
    protected function createOrderDetails(Order $order, $cartItems): void
    {
        foreach ($cartItems as $item) {
            $isDb      = Auth::check();
            $variantId = $isDb ? $item->product_variant_id : $item['variant_id'];
            $price     = $isDb ? $item->productVariant->product->price : $item['price'];
            $quantity  = $isDb ? $item->quantity : $item['quantity'];
            $productId = $isDb ? $item->productVariant->product_id : $item['product_id'];

            $order->orderDetails()->create([
                'product_id'         => $productId,
                'product_variant_id' => $variantId,
                'quantity'           => $quantity,
                'price'              => $price,
                'subtotal'           => $price * $quantity,
            ]);

            // Kurangi stok
            ProductVariant::where('id', $variantId)->decrement('stock', $quantity);
        }
    }
}
