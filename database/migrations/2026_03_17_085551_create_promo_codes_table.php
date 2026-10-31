<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();

            $table->string('code')->unique();

            // Target diskon
            $table->enum('discount_target', ['product', 'shipping', 'both'])->default('product');

            // Diskon produk
            $table->enum('product_discount_type', ['fixed', 'percentage'])->nullable();

            $table->decimal('product_discount_value', 15, 2)->nullable();

            // Diskon ongkir
            $table->enum('shipping_discount_type', ['fixed', 'percentage', 'free'])->nullable();

            $table->decimal('shipping_discount_value', 15, 2)->nullable();
            $table->unsignedBigInteger('max_shipping_discount')->nullable();

            // Batas penggunaan
            $table->unsignedInteger('max_usage')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            // Minimal belanja
            $table->unsignedBigInteger('min_order')->default(0);

            // Masa berlaku
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo_codes');
    }
};
