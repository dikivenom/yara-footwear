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
        Schema::create('promo_codes', function (Blueprint $table) {
            $table->id();

            $table->string('code')->unique();

            // tipe diskon
            $table->enum('discount_type', ['fixed', 'percentage']);

            // nilai diskon
            $table->unsignedBigInteger('discount_value');

            // batas penggunaan
            $table->unsignedInteger('max_usage')->nullable();
            $table->unsignedInteger('used_count')->default(0);

            // minimal belanja
            $table->unsignedBigInteger('min_order')->default(0);

            // masa berlaku
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();

            // status
            $table->boolean('is_active')->default(true);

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
