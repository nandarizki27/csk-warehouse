<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\DailyLeftover;
use App\Models\LeftoverConsolidation;
use App\Models\Pos\PosOrder;
use App\Models\PotatoPurchase;
use App\Models\SupportMaterialUsage;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\DistributionService;
use App\Services\PotatoStockService;
use App\Services\ReportService;
use Database\Seeders\WhCartSeeder;
use DomainException;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

class ClosingReportTest extends TestCase
{
    private const D1 = '2026-12-18';

    private const D2 = '2026-12-19';

    private User $owner;

    private ClosingService $closing;

    private DistributionService $dist;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => null, 2 => 'Cabang Utama', 3 => 'Cabang 2', 4 => 'Cabang 3', 5 => 'Cabang 4'] as $id => $b) {
            $u = $this->makeUser(['id' => $id, 'email' => "e$id@demo.test", 'branch_name' => $b]);
            $id === 1 && $this->owner = $u;
        }
        $this->seed(WhCartSeeder::class);
        $this->makePosTables();
        $this->closing = app(ClosingService::class);
        $this->dist = app(DistributionService::class);

        (new PotatoStockService)->recordPurchase([
            'purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'S',
            'qty_kg' => 700, 'price_per_kg' => 12000, 'payment_type' => 'credit',
        ]);
    }

    private function cart(string $code): Cart
    {
        return Cart::where('code', $code)->firstOrFail();
    }

    private function quota(): array
    {
        return Cart::pluck('daily_quota_kg', 'id')->map(fn ($v) => (float) $v)->all();
    }

    private function leftovers(array $byCode): array
    {
        $out = [];
        foreach ($byCode as $code => $kg) {
            $out[$this->cart($code)->id] = $kg;
        }

        return $out;
    }

    public function test_pooling_example_from_spec_g1_gets_38kg_and_quota_unchanged(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());

        $c = $this->closing->close(self::D1, $this->leftovers(['G1' => 0, 'G2' => 5, 'G3' => 2, 'G4' => 1]), $this->cart('G1')->id);

        $this->assertEquals(8, $c->total_kg);                       // 0 + 5 + 2 + 1
        $this->assertSame(8 * 12000, (int) $c->total_cost);          // nilai sisa dibawa
        $this->assertSame(self::D2, $c->target_date->toDateString()); // default: besok

        // Besok: G1 tetap menerima kuota 30 kg baru dari gudang (gudang hanya terpotong 30 untuk G1)
        $this->dist->distributeMorning(self::D2, [$this->cart('G1')->id => 30]);
        $g1 = $this->closing->snapshot(self::D2)->firstWhere('cart.code', 'G1');

        $this->assertEquals(30, $g1->received_kg);
        $this->assertEquals(8, $g1->carry_kg);
        $this->assertEquals(38, $g1->pool_kg);                       // 30 + 8
        $this->assertSame(30 * 12000 + 96000, $g1->pool_cost);
        $this->assertEquals(100 + 30, 700 - app(PotatoStockService::class)->availableKg());
        $this->assertEquals(30, $this->cart('G1')->daily_quota_kg);  // kuota tidak dikurangi
    }

    public function test_leftover_cost_is_weighted_average_of_pool(): void
    {
        $svc = new PotatoStockService;
        $svc->recordPurchase(['purchase_date' => '2026-12-15', 'type' => 'retail', 'supplier_name' => 'E', 'qty_kg' => 50, 'price_per_kg' => 15000, 'payment_type' => 'cash']);
        $g2 = $this->cart('G2');
        // D1: G2 terima 25 kg dari batch @12.000; sisa 5 -> limpah ke G2 besok (nilai 60.000)
        $this->dist->distributeMorning(self::D1, [$g2->id => 25]);
        $this->closing->close(self::D1, [$g2->id => 5], $g2->id);

        // D2: G2 terima 10 kg @12.000 (batch lama masih ada) -> pool 15 kg senilai 120.000+60.000
        $this->dist->distributeMorning(self::D2, [$g2->id => 10]);
        $this->closing->close(self::D2, [$g2->id => 3], $g2->id);

        $row = DailyLeftover::whereDate('business_date', self::D2)->where('cart_id', $g2->id)->first();
        $this->assertSame(36000, (int) $row->leftover_cost); // 3 kg x 12.000
    }

    public function test_leftover_cannot_exceed_sellable_stock(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('melebihi stok siap jual');
        $this->closing->close(self::D1, $this->leftovers(['G2' => 26]), $this->cart('G1')->id);
    }

    public function test_leftover_requires_active_target_and_future_date(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());
        $left = $this->leftovers(['G2' => 5]);

        try {
            $this->closing->close(self::D1, $left, null);
            $this->fail('target wajib');
        } catch (DomainException $e) {
            $this->assertStringContainsString('gerobak aktif', $e->getMessage());
        }
        $this->assertSame(0, DailyLeftover::count()); // transaksi dibatalkan

        $this->expectException(DomainException::class);
        $this->closing->close(self::D1, $left, $this->cart('G1')->id, self::D1);
    }

    public function test_reclose_updates_and_zero_leftover_removes_consolidation(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());
        $g1 = $this->cart('G1')->id;

        $this->closing->close(self::D1, $this->leftovers(['G2' => 5]), $g1);
        $this->closing->close(self::D1, $this->leftovers(['G2' => 7]), $g1);
        $this->assertSame(1, LeftoverConsolidation::count());
        $this->assertEquals(7, LeftoverConsolidation::first()->total_kg);

        $this->assertNull($this->closing->close(self::D1, [], null));
        $this->assertSame(0, LeftoverConsolidation::count());
    }

    public function test_cannot_reclose_when_target_date_already_closed(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());
        $g1 = $this->cart('G1')->id;
        $this->closing->close(self::D1, $this->leftovers(['G2' => 5]), $g1);

        $this->dist->distributeMorning(self::D2, [$g1 => 30]);
        $this->closing->close(self::D2, [], null); // D2 ditutup

        $this->expectException(DomainException::class);
        $this->closing->close(self::D1, $this->leftovers(['G2' => 6]), $g1);
    }

    public function test_report_profit_per_cart_with_wib_day_boundaries(): void
    {
        $g1 = $this->cart('G1');
        $this->dist->distributeMorning(self::D1, $this->quota());
        $this->closing->close(self::D1, [], null);
        SupportMaterialUsage::create(['cart_id' => $g1->id, 'usage_date' => self::D1, 'material_name' => 'Sosis', 'quantity' => 2, 'unit' => 'bungkus', 'total_cost' => 10000]);

        $o = fn ($method, $status, $total, $paidAtUtc, $cashier = 2) => DB::table('orders')->insert([
            'cashier_id' => $cashier, 'payment_method' => $method, 'status' => $status, 'total' => $total, 'paid_at' => $paidAtUtc,
        ]);
        $o('cash', 'paid', 600000, '2026-12-17 23:00:00');      // 06:00 WIB 18 Des  -> masuk
        $o('qris', 'paid', 400000, '2026-12-18 16:30:00');      // 23:30 WIB 18 Des  -> masuk
        $o('cash', 'paid', 77777, '2026-12-18 17:30:00');       // 00:30 WIB 19 Des  -> TIDAK masuk
        $o('cash', 'paid', 88888, '2026-12-17 16:59:00');       // 23:59 WIB 17 Des  -> TIDAK masuk
        $o('cash', 'refunded', 99999, '2026-12-18 02:00:00');   // refund -> TIDAK masuk
        $o('cash', 'cancelled', 55555, '2026-12-18 02:00:00');  // batal -> TIDAK masuk
        $o('cash', 'paid', 123456, '2026-12-18 02:00:00', 3);   // gerobak lain
        DB::table('expenses')->insert(['user_id' => 2, 'amount' => 20000, 'created_at' => '2026-12-18 03:00:00']);
        DB::table('expenses')->insert(['user_id' => 2, 'amount' => 9999, 'created_at' => '2026-12-18 17:10:00']); // 19 Des WIB

        $r = app(ReportService::class)->range(self::D1, self::D1);
        $row = $r['rows']->firstWhere('cart.code', 'G1');

        $this->assertSame(600000, $row->cash);
        $this->assertSame(400000, $row->qris);
        $this->assertSame(1000000, $row->omzet);
        $this->assertSame(30 * 12000, $row->potato_hpp);
        $this->assertSame(10000, $row->support);
        $this->assertSame(20000, $row->petty);
        $this->assertSame(1000000 - 360000 - 10000 - 20000, $row->profit);
        $this->assertSame(0, $r['unclosed']);
        $this->assertSame(123456, $r['rows']->firstWhere('cart.code', 'G2')->omzet);
    }

    public function test_report_uses_carried_leftover_value_and_shows_debt_allocation(): void
    {
        $g1 = $this->cart('G1');
        $this->dist->distributeMorning(self::D1, $this->quota());
        $this->closing->close(self::D1, $this->leftovers(['G2' => 5, 'G3' => 2, 'G4' => 1]), $g1->id);
        $this->dist->distributeMorning(self::D2, [$g1->id => 30]);
        $this->closing->close(self::D2, [], null);

        $purchase = PotatoPurchase::first();
        app(PotatoStockService::class)->recordPayment($purchase, 1000000, self::D1);

        $r = app(ReportService::class)->range(self::D1, self::D2);
        // HPP kentang total periode: 100 kg + 30 kg keluar gudang; sisa 8 kg dibawa lalu terpakai habis (nilai masuk=keluar di G1 saat closing D2 nol)
        $g1Row = $r['rows']->firstWhere('cart.code', 'G1');
        $this->assertSame(30 * 12000 + 30 * 12000 + 96000, $g1Row->potato_hpp); // limpahan 8 kg ikut jadi biaya G1 hari-2
        $this->assertSame(1000000, $r['debt']->paid_in_range);
        $this->assertSame(8400000 - 1000000, $r['debt']->outstanding);
        $this->assertSame($r['totals']->profit - 1000000, $r['debt']->profit_after_installments);
    }

    public function test_pos_models_are_read_only(): void
    {
        $this->expectException(LogicException::class);
        $order = new PosOrder;
        $order->cashier_id = 2;
        $order->save();
    }

    public function test_pages_render_and_closing_http_flow(): void
    {
        $this->dist->distributeMorning(self::D1, $this->quota());
        $left = $this->leftovers(['G2' => 5, 'G3' => 2, 'G4' => 1]);

        $this->actingAs($this->owner)->get('/closing?date='.self::D1)->assertOk();
        $this->post('/closing', ['date' => self::D1, 'left' => $left, 'target_cart_id' => $this->cart('G1')->id, 'target_date' => self::D2])
            ->assertRedirect('/closing?date='.self::D1);
        $this->get('/closing?date='.self::D1)->assertOk()->assertSee('8 kg');

        $this->post('/closing', ['date' => self::D1, 'left' => $this->leftovers(['G2' => 99]), 'target_cart_id' => $this->cart('G1')->id])
            ->assertSessionHasErrors('left');

        $this->get('/reports?from='.self::D1.'&to='.self::D2)->assertOk()->assertSee('Laba Bersih');
        $this->get('/reports')->assertOk();
    }
}
