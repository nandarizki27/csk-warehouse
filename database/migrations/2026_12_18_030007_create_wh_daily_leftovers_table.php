<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sisa kentang mentah (kg) per gerobak saat closing harian. 1 baris per gerobak per hari.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_daily_leftovers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('wh_carts');
            $table->date('business_date');
            $table->decimal('leftover_kg', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['cart_id', 'business_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_daily_leftovers');
    }
};
