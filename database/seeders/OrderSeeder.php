<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        /*
         * =========================================================
         * USER DUMMY
         * =========================================================
         */
        $user = User::updateOrCreate(
            [
                'email' => 'dito@gmail.com',
            ],
            [
                'name' => 'Dito',
                'password' => Hash::make('Password123'),
                'role' => 'customer',
                'email_verified_at' => now(),
            ]
        );

        /*
         * =========================================================
         * AMBIL VARIAN PRODUK
         *
         * Produk : Hana Mules
         * Warna  : Black
         * Ukuran : 38
         * =========================================================
         */
        $variant = ProductVariant::whereHas('product', function ($query) {
            $query->where('slug', 'hana-mules');
        })
            ->whereHas('color', function ($query) {
                $query->where('name', 'Black');
            })
            ->whereHas('size', function ($query) {
                $query->where('size', '38');
            })
            ->first();

        /*
         * Jika varian tidak ditemukan
         */
        if (!$variant) {
            $this->command->error(
                'Varian Hana Mules / Black / 38 tidak ditemukan.'
            );

            $this->command->error(
                'Pastikan product, color, size, dan product_variant sudah di-seed terlebih dahulu.'
            );

            return;
        }

        /*
         * =========================================================
         * PRODUK
         * =========================================================
         */
        $product = $variant->product;

        /*
         * Harga produk
         */
        $price = (int) $product->price;

        /*
         * Quantity
         */
        $quantity = 1;

        /*
         * Subtotal produk
         */
        $subtotal = $price * $quantity;

        /*
         * =========================================================
         * ONGKIR
         * =========================================================
         */
        $deliveryFee = 20000;

        /*
         * =========================================================
         * DISKON
         * =========================================================
         */
        $discount = 0;

        /*
         * =========================================================
         * GRAND TOTAL
         * =========================================================
         */
        $grandTotal = $subtotal + $deliveryFee - $discount;

        /*
         * =========================================================
         * ORDER
         * =========================================================
         *
         * Status sengaja dibuat PENDING supaya bisa dites
         * menggunakan tombol "Bayar Sekarang" dan Midtrans Sandbox.
         */
        $order = Order::updateOrCreate(
            [
                'order_code' => 'ORD-TEST001',
            ],
            [
                'user_id' => $user->id,
                'promo_code_id' => null,

                // Payment
                'payment_status' => 'pending',
                'payment_type' => null,
                'midtrans_transaction_id' => null,
                'midtrans_order_id' => 'ORD-TEST001',
                'payment_url' => null,
                'paid_at' => null,

                // Customer
                'name' => $user->name,
                'phone' => '081234567890',
                'email' => $user->email,
                'address' => 'Jl. Selang No. 14, Babakan, Bogor Tengah',
                'city' => 'BOGOR',
                'post_code' => '16128',

                // Pricing
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'discount' => $discount,
                'grand_total' => $grandTotal,

                // Status
                'status' => Order::STATUS_PENDING,
                'expires_at' => now()->addHours(2),
            ]
        );

        /*
         * =========================================================
         * ORDER DETAIL
         * =========================================================
         *
         * Hapus detail lama terlebih dahulu supaya Seeder
         * aman dijalankan berkali-kali.
         */
        $order->orderDetails()->delete();

        /*
         * product_id WAJIB diisi karena kolom tersebut
         * memiliki NOT NULL constraint di database.
         */
        $order->orderDetails()->create([
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => $quantity,
            'price' => $price,
            'subtotal' => $subtotal,
        ]);

        /*
         * =========================================================
         * INFORMASI
         * =========================================================
         */
        $this->command->info('==========================================');
        $this->command->info('Dummy order berhasil dibuat!');
        $this->command->info('Order Code : ' . $order->order_code);
        $this->command->info('User       : ' . $user->email);
        $this->command->info('Product    : ' . $product->name);
        $this->command->info('Color      : Black');
        $this->command->info('Size       : 38');
        $this->command->info('Quantity   : ' . $quantity);
        $this->command->info('Subtotal   : Rp ' . number_format($subtotal, 0, ',', '.'));
        $this->command->info('Ongkir     : Rp ' . number_format($deliveryFee, 0, ',', '.'));
        $this->command->info('Total      : Rp ' . number_format($grandTotal, 0, ',', '.'));
        $this->command->info('Status     : ' . $order->status);
        $this->command->info('Payment    : ' . $order->payment_status);
        $this->command->info('==========================================');
    }
}