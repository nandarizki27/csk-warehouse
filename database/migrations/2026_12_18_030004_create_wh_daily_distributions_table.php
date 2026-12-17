<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Distribusi kentang gudang -> gerobak. type=morning (jatah pagi sesuai kuota)
 * atau topup (stok darurat tengah hari). Satu gerobak bisa punya banyak baris per hari.
 * total_cost = nilai FIFO (jumlah dari wh_stock_allocations).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_daily_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('wh_carts');
            $table->date('distribution_date');
            $table->enum('type', ['morning', 'topup'])->default('morning');
            $table->decimal('qty_kg', 10, 2);
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['cart_id', 'distribution_date']);
            $table->index('distribution_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_daily_distributions');
    }
};
