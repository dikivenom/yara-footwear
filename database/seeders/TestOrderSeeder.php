<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class TestOrderSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::first();

        if (!$user) {
            $this->command->error('Tidak ada user.');
            return;
        }

        $variant = ProductVariant::with('product')->first();

        if (!$variant) {
            $this->command->error('Tidak ada product variant.');
            return;
        }

        $order = Order::create([
            'user_id' => $user->id,

            'order_code' => Order::generateOrderCode(),

            'name' => $user->name,
            'phone' => '081234567890',
            'email' => $user->email,
            'address' => 'Jl. Contoh No. 1',
            'city' => 'Bogor',
            'post_code' => '16111',

            'subtotal' => $variant->product->price,
            'delivery_fee' => 20000,
            'discount' => 0,
            'grand_total' => $variant->product->price + 20000,

            'status' => 'pending',
            'payment_status' => 'pending',
        ]);

        OrderDetail::create([
            'order_id' => $order->id,
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'quantity' => 1,
            'price' => $variant->product->price,
            'subtotal' => $variant->product->price,
        ]);

        Payment::create([
            'order_id' => $order->id,
            'status' => 'pending',
            'midtrans_order_id' => $order->order_code,
        ]);

        $this->command->info('========================================');
        $this->command->info('Dummy Order berhasil dibuat');
        $this->command->info('Order Code : ' . $order->order_code);
        $this->command->info('URL : /pesanan/' . $order->order_code);
        $this->command->info('========================================');
    }
}