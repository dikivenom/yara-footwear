<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->foreignId('promo_code_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('order_code')->unique();

            // payment (Midtrans)
            $table->string('payment_status')->default('pending');
            $table->string('payment_type')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->string('midtrans_order_id')->nullable();
            $table->text('payment_url')->nullable();
            $table->timestamp('paid_at')->nullable();

            // customer info
            $table->string('name');
            $table->string('phone');
            $table->string('email');
            $table->text('address');
            $table->string('city');
            $table->string('post_code');

            // shipping (Biteship)
            $table->string('destination_area_id', 100)->nullable(); // area_id tujuan Biteship (mis. "IDNP9...")
            $table->string('courier', 50)->nullable();               // kode kurir: jne, jnt, ...
            $table->string('shipping_service', 50)->nullable();      // kode layanan: reg, yes, ...
            $table->string('tracking_number')->nullable();           // resi, diisi dari webhook
            $table->string('shipping_status', 50)->nullable();       // status pengiriman dari Biteship
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            // pricing
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('delivery_fee')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('grand_total')->default(0);

            // order status
            $table->string('status')->default('pending');       // pending, paid, processing, shipped, completed, expired, cancelled
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            // index
            $table->index('user_id');
            $table->index('promo_code_id');
            $table->index('status');
            $table->index('payment_status');
            $table->index('tracking_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};