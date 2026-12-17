<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buku besar pembayaran/cicilan hutang supplier per transaksi kulakan.
 * Pembelian tunai otomatis dibuatkan 1 baris pelunasan (diatur di service).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wh_supplier_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('potato_purchase_id')->constrained('wh_potato_purchases')->restrictOnDelete();
            $table->date('paid_date');
            $table->unsignedBigInteger('amount');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['potato_purchase_id', 'paid_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wh_supplier_payments');
    }
};
