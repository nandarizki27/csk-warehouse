<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * PENTING: db_pos_csk dipakai bersama POS Irsan. Jangan membuat/mengubah baris di
 * tabel milik Irsan (users, orders, dll). Hanya seed tabel wh_*.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(WhCartSeeder::class);
    }
}
