<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Modal bahan pendukung non-kentang per gerobak per hari (cimol, otak-otak, tahu,
 * sosis, bumbu, mayzena, royco, dll). Tanpa stok gudang & tanpa hutang.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_support_material_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('wh_carts');
            $table->date('usage_date');
            $table->string('material_name', 100);
            $table->decimal('quantity', 10, 2);
            $table->enum('unit', ['kg', 'ball', 'bungkus', 'renteng']);
            $table->unsignedBigInteger('total_cost');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['cart_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_support_material_usages');
    }
};
