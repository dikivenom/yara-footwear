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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained()
                ->cascadeOnDelete();

            // metode pembayaran
            $table->string('method')->nullable(); // qris, bca, gopay

            // status pembayaran
            $table->string('status')->default('pending');
            // pending, paid, failed, expire

            // dari Midtrans
            $table->string('transaction_id')->nullable();
            $table->string('payment_type')->nullable();

            // simpan response Midtrans (optional tapi powerful)
            $table->json('payload')->nullable();

            // waktu pembayaran berhasil
            $table->timestamp('paid_at')->nullable();

            $table->string('midtrans_order_id')->nullable();
            $table->string('midtrans_transaction_id')->nullable();
            $table->unique('midtrans_transaction_id');
            $table->text('snap_token')->nullable();
            $table->string('fraud_status')->nullable(); // accept, deny
            $table->string('transaction_status')->nullable(); // settlement (settlement = pembayaran sudah BERHASIL dan DITERIMA), pending, dll 
            //settlement = pembayaran sudah BERHASIL dan DITERIMA
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
