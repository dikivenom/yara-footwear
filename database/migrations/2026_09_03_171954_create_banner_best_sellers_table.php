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
    Schema::create('banner_best_sellers', function (Blueprint $table) {
        $table->id();
        $table->string('image_left');
        $table->string('image_right');
        $table->string('link')->nullable();
        $table->unsignedInteger('sort_order')->default(0);
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('banner_best_sellers');
}
};
