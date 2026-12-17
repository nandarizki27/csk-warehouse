<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seed master 4 gerobak (G1-G4) -> user cabang milik POS Irsan (read-only).
 * Idempotent: aman dijalankan berulang (updateOrInsert per user_id).
 */
class WhCartSeeder extends Seeder
{
    public function run(): void
    {
        $carts = [
            ['user_id' => 2, 'code' => 'G1', 'name' => 'Gerobak 1 (Cabang Utama)', 'daily_quota_kg' => 30],
            ['user_id' => 3, 'code' => 'G2', 'name' => 'Gerobak 2 (Cabang 2)',     'daily_quota_kg' => 25],
            ['user_id' => 4, 'code' => 'G3', 'name' => 'Gerobak 3 (Cabang 3)',     'daily_quota_kg' => 25],
            ['user_id' => 5, 'code' => 'G4', 'name' => 'Gerobak 4 (Cabang 4)',     'daily_quota_kg' => 20],
        ];

        // Gagal dengan pesan jelas jika user cabang POS belum ada (bukan error FK samar).
        $existing = DB::table('users')->whereIn('id', array_column($carts, 'user_id'))->pluck('id')->all();
        $missing = array_diff(array_column($carts, 'user_id'), $existing);
        if ($missing) {
            throw new \RuntimeException(
                'User cabang POS tidak ditemukan di tabel users: id '.implode(', ', $missing).
                '. Pastikan DB db_pos_csk milik Irsan sudah ter-import.'
            );
        }

        foreach ($carts as $cart) {
            DB::table('wh_carts')->updateOrInsert(
                ['user_id' => $cart['user_id']],
                $cart + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
