<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kulakan kentang ke Gudang Pusat. Setiap baris = 1 batch FIFO
 * (remaining_kg berkurang saat distribusi, price_per_kg = harga batch tsb).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_potato_purchases', function (Blueprint $table) {
            $table->id();
            $table->date('purchase_date');                               // tanggal bisnis (WIB)
            $table->enum('type', ['weekly', 'retail']);                  // utama mingguan / eceran
            $table->string('supplier_name', 100);
            $table->decimal('qty_kg', 10, 2);
            $table->decimal('remaining_kg', 10, 2);                      // sisa batch untuk FIFO
            $table->unsignedBigInteger('price_per_kg');                  // rupiah
            $table->unsignedBigInteger('total_cost');                    // rupiah = qty_kg * price_per_kg
            $table->enum('payment_type', ['credit', 'cash']);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->text('note')->nullable();
            $table->timestamps();

            // Urutan FIFO: batch tertua yang masih punya sisa
            $table->index(['remaining_kg', 'purchase_date', 'id'], 'wh_pp_fifo_idx');
            $table->index('payment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_potato_purchases');
    }
};
