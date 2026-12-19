<?php

namespace Tests\Feature;

use App\Services\ReportService;
use Database\Seeders\WhCartSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReportPaidAtFallbackTest extends TestCase
{
    public function test_paid_order_without_paid_at_falls_back_to_created_at(): void
    {
        foreach ([1 => null, 2 => 'Cabang Utama', 3 => 'Cabang 2', 4 => 'Cabang 3', 5 => 'Cabang 4'] as $id => $branch) {
            $this->makeUser(['id' => $id, 'email' => "e$id@demo.test", 'branch_name' => $branch]);
        }
        $this->seed(WhCartSeeder::class);
        $this->makePosTables();

        // Hari bisnis 18 Des 2026 (WIB) = 17 Des 17:00 s.d. 18 Des 16:59 UTC.
        $o = fn ($status, $total, $paidAt, $createdAt) => DB::table('orders')->insert([
            'cashier_id' => 2, 'payment_method' => 'qris', 'status' => $status,
            'total' => $total, 'paid_at' => $paidAt, 'created_at' => $createdAt,
        ]);
        $o('paid', 13000, null, '2026-12-18 03:00:00');                  // paid_at kosong, dibuat 18 Des -> MASUK (fallback)
        $o('paid', 5000, null, '2026-12-19 03:00:00');                   // paid_at kosong, dibuat 19 Des -> tidak masuk
        $o('paid', 7000, '2026-12-18 04:00:00', '2026-12-10 03:00:00');  // paid_at menang atas created_at -> MASUK
        $o('paid', 9000, '2026-12-19 04:00:00', '2026-12-18 03:00:00');  // paid_at di luar hari -> tidak masuk walau created_at di dalam
        $o('cancelled', 4000, null, '2026-12-18 03:00:00');              // bukan paid -> tidak masuk

        $row = app(ReportService::class)->range('2026-12-18', '2026-12-18')['rows']->firstWhere('cart.code', 'G1');

        $this->assertSame(13000 + 7000, $row->omzet);
        $this->assertSame(2, (int) $row->trx);
    }
}
