<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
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

            // payment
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

            // pricing
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('delivery_fee')->default(0);
            $table->unsignedBigInteger('discount')->default(0);
            $table->unsignedBigInteger('grand_total')->default(0);

            // order status
            $table->string('status')->default('pending');
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();

            // index
            $table->index('user_id');
            $table->index('promo_code_id');
            $table->index('status'); //Status Order (pending, processing,shipped, completed, cancelled)
            $table->index('payment_status'); //Midtrans Status Payment (pending, success, failed, expired)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
