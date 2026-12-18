<?php

namespace Tests\Feature;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\DailyDistribution;
use App\Models\PotatoPurchase;
use App\Models\StockAllocation;
use App\Models\SupportMaterialUsage;
use App\Models\User;
use App\Services\DistributionService;
use App\Services\PotatoStockService;
use Database\Seeders\WhCartSeeder;
use Tests\TestCase;

class DistributionFlowTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => null, 2 => 'Cabang Utama', 3 => 'Cabang 2', 4 => 'Cabang 3', 5 => 'Cabang 4'] as $id => $b) {
            $u = $this->makeUser(['id' => $id, 'email' => "e$id@demo.test", 'branch_name' => $b]);
            $id === 1 && $this->owner = $u;
        }
        $this->seed(WhCartSeeder::class);
    }

    private function stock(float $kg, int $price, string $date = '2026-12-14'): PotatoPurchase
    {
        return (new PotatoStockService)->recordPurchase([
            'purchase_date' => $date, 'type' => 'weekly', 'supplier_name' => 'S',
            'qty_kg' => $kg, 'price_per_kg' => $price, 'payment_type' => 'credit',
        ]);
    }

    private function quota(): array
    {
        return Cart::orderBy('code')->pluck('daily_quota_kg', 'id')->map(fn ($v) => (float) $v)->all();
    }

    public function test_morning_distribution_takes_quota_fifo_and_costs_by_batch(): void
    {
        $old = $this->stock(40, 10000, '2026-12-07');
        $new = $this->stock(700, 12000);

        $made = app(DistributionService::class)->distributeMorning('2026-12-18', $this->quota()); // 30+25+25+20

        $this->assertCount(4, $made);
        $this->assertEquals(100, $made->sum('qty_kg'));
        // 40 kg @10.000 + 60 kg @12.000
        $this->assertSame(40 * 10000 + 60 * 12000, (int) $made->sum('total_cost'));
        $this->assertEquals(0, $old->fresh()->remaining_kg);
        $this->assertEquals(640, $new->fresh()->remaining_kg);
        // G1 (30 kg) murni dari batch tua; G2 (25 kg) terbelah 10 tua + 15 baru
        $g2 = $made->firstWhere('cart_id', Cart::where('code', 'G2')->value('id'));
        $this->assertSame(10 * 10000 + 15 * 12000, (int) $g2->total_cost);
        $this->assertCount(2, $g2->allocations);
    }

    public function test_morning_is_atomic_when_stock_is_insufficient(): void
    {
        $p = $this->stock(60, 10000); // kuota total 100

        $this->expectException(InsufficientStockException::class);
        try {
            app(DistributionService::class)->distributeMorning('2026-12-18', $this->quota());
        } finally {
            $this->assertEquals(60, $p->fresh()->remaining_kg);
            $this->assertSame(0, DailyDistribution::count());
        }
    }

    public function test_second_morning_for_same_cart_and_date_is_rejected(): void
    {
        $this->stock(700, 12000);
        $g1 = Cart::where('code', 'G1')->value('id');
        $svc = app(DistributionService::class);

        $svc->distributeMorning('2026-12-18', [$g1 => 30]);
        $this->expectException(\DomainException::class);
        $svc->distributeMorning('2026-12-18', [$g1 => 30]);
    }

    public function test_topup_adds_second_row_and_void_restores_stock(): void
    {
        $batch = $this->stock(100, 12000);
        $svc = app(DistributionService::class);
        $g1 = Cart::where('code', 'G1')->first();

        $svc->distributeMorning('2026-12-18', [$g1->id => 30]);
        $top = $svc->topUp($g1, '2026-12-18', 8, 'ramai');

        $this->assertSame('topup', $top->type);
        $this->assertSame(8 * 12000, (int) $top->total_cost);
        $this->assertEquals(62, $batch->fresh()->remaining_kg);

        $svc->void($top);
        $this->assertEquals(70, $batch->fresh()->remaining_kg);
        $this->assertSame(0, StockAllocation::where('daily_distribution_id', $top->id)->count());
    }

    public function test_inactive_cart_cannot_receive_stock(): void
    {
        $this->stock(100, 12000);
        $g4 = Cart::where('code', 'G4')->first();
        $g4->update(['is_active' => false]);

        $this->expectException(\DomainException::class);
        app(DistributionService::class)->topUp($g4, '2026-12-18', 5);
    }

    public function test_pages_and_http_flow(): void
    {
        $this->stock(700, 12000);
        $qty = collect($this->quota())->all();

        $this->actingAs($this->owner)->get('/distributions?date=2026-12-18')->assertOk();
        $this->post('/distributions/morning', ['date' => '2026-12-18', 'qty' => $qty])
            ->assertRedirect('/distributions?date=2026-12-18');
        $this->assertSame(4, DailyDistribution::count());

        // gudang 600; top-up melebihi stok ditolak dengan pesan jelas
        $g1 = Cart::where('code', 'G1')->value('id');
        $this->post('/distributions/topup', ['date' => '2026-12-18', 'cart_id' => $g1, 'qty_kg' => 9999])
            ->assertSessionHasErrors('qty_kg');

        $this->post('/distributions/topup', ['date' => '2026-12-18', 'cart_id' => $g1, 'qty_kg' => 8])->assertSessionHasNoErrors();
        $this->get('/distributions?date=2026-12-18')->assertOk()->assertSee('38 kg');
    }

    public function test_support_materials_crud(): void
    {
        $g2 = Cart::where('code', 'G2')->value('id');

        $this->actingAs($this->owner)->post('/support-materials', [
            'usage_date' => '2026-12-18', 'cart_id' => $g2, 'material_name' => 'Sosis',
            'quantity' => 3, 'unit' => 'bungkus', 'total_cost' => 45000,
        ])->assertRedirect('/support-materials?date=2026-12-18');

        $this->get('/support-materials?date=2026-12-18')->assertOk()->assertSee('Sosis')->assertSee('Rp45.000');
        $this->post('/support-materials', ['usage_date' => '2026-12-18', 'cart_id' => $g2, 'material_name' => 'X', 'quantity' => 1, 'unit' => 'liter', 'total_cost' => 1])
            ->assertSessionHasErrors('unit');

        $this->delete('/support-materials/'.SupportMaterialUsage::value('id'))->assertRedirect();
        $this->assertSame(0, SupportMaterialUsage::count());
    }
}
