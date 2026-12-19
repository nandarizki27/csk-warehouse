<?php

namespace Tests;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite(); // tes tidak butuh build aset (manifest.json)

        // Tabel `users` milik POS Irsan tidak dibuat oleh migration proyek ini.
        // Untuk tes (SQLite in-memory) kita tiru kolom aslinya dari db_pos_csk.
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('store_id')->nullable();
                $table->string('name');
                $table->string('branch_name')->nullable();
                $table->string('phone', 25)->nullable();
                $table->string('address')->nullable();
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
            });
        }

        $this->artisan('migrate'); // tabel wh_* (users sudah ada di atas)
    }

    /** Buat user di tabel tiruan POS (password: "password"). */
    protected function makeUser(array $attrs = []): User
    {
        return User::forceCreate($attrs + [
            'store_id' => 1,
            'name' => 'Demo User',
            'branch_name' => null,
            'email' => 'u'.uniqid().'@demo.test',
            'password' => 'password',
            'is_active' => true,
        ]);
    }

    /** Tiru tabel `orders` & `expenses` milik POS Irsan (hanya kolom yang dibaca laporan). */
    protected function makePosTables(): void
    {
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('cashier_id');
            $t->string('payment_method');
            $t->string('status');
            $t->unsignedBigInteger('total');
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id');
            $t->integer('amount');
            $t->string('description')->default('');
            $t->timestamp('created_at')->nullable();
        });
    }
}
