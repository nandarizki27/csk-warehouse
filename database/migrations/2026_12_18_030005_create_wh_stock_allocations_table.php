<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak FIFO: setiap distribusi mengambil kg dari 1..n batch kulakan.
 * unit_cost = snapshot harga/kg batch saat dipotong (audit HPP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_stock_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('potato_purchase_id')->constrained('wh_potato_purchases')->restrictOnDelete();
            $table->foreignId('daily_distribution_id')->constrained('wh_daily_distributions')->cascadeOnDelete();
            $table->decimal('qty_kg', 10, 2);
            $table->unsignedBigInteger('unit_cost');
            $table->timestamps();

            $table->index('potato_purchase_id');
            $table->index('daily_distribution_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_stock_allocations');
    }
};
