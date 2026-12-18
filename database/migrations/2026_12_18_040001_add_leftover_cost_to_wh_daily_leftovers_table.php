<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Snapshot nilai sisa (rupiah) per gerobak saat closing, supaya HPP harian tidak
 * bergeser walau data distribusi berubah belakangan. HPP kentang harian =
 * nilai keluar gudang + nilai sisa masuk - leftover_cost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wh_daily_leftovers', function (Blueprint $table) {
            $table->unsignedBigInteger('leftover_cost')->default(0)->after('leftover_kg');
        });
    }

    public function down(): void
    {
        Schema::table('wh_daily_leftovers', function (Blueprint $table) {
            $table->dropColumn('leftover_cost');
        });
    }
};
