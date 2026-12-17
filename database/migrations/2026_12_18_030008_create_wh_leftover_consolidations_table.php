<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pooling sisa 4 gerobak pada business_date, dilimpahkan ke 1 gerobak tujuan pada target_date.
 * Kuota tetap tidak dikurangi. total_cost = nilai sisa yang dibawa (dasar HPP opsi b):
 *   HPP harian = nilai kentang keluar gudang + nilai sisa masuk - nilai sisa keluar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_leftover_consolidations', function (Blueprint $table) {
            $table->id();
            $table->date('business_date')->unique();
            $table->decimal('total_kg', 10, 2);
            $table->unsignedBigInteger('total_cost')->default(0);
            $table->foreignId('target_cart_id')->constrained('wh_carts');
            $table->date('target_date');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('target_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_leftover_consolidations');
    }
};
