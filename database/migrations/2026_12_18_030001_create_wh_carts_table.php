<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Master 4 gerobak. Setiap gerobak dipetakan ke 1 user cabang milik POS Irsan
 * (tabel `users` hanya dibaca, strukturnya tidak diubah).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users');
            $table->string('code', 10)->unique();          // G1..G4
            $table->string('name', 100);
            $table->decimal('daily_quota_kg', 8, 2);       // kuota tetap harian
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_carts');
    }
};
