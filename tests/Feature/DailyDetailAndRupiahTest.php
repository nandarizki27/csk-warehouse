<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\PotatoPurchase;
use App\Models\SupportMaterialUsage;
use App\Models\User;
use App\Services\ClosingService;
use App\Services\DistributionService;
use App\Services\PotatoStockService;
use Database\Seeders\WhCartSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DailyDetailAndRupiahTest extends TestCase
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
        $this->makePosTables();
    }

    private function g(string $code): Cart
    {
        return Cart::where('code', $code)->firstOrFail();
    }

    public function test_daily_detail_shows_flow_batches_hpp_and_pos_numbers(): void
    {
        $svc = new PotatoStockService;
        $svc->recordPurchase(['purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'S', 'qty_kg' => 700, 'price_per_kg' => 12000, 'payment_type' => 'credit']);
        $dist = app(DistributionService::class);
        $closing = app(ClosingService::class);
        $g1 = $this->g('G1');

        // Hari 1: semua gerobak; G2 sisa 8 kg dilimpahkan ke G1
        $dist->distributeMorning('2026-12-18', Cart::pluck('daily_quota_kg', 'id')->map(fn ($v) => (float) $v)->all());
        $closing->close('2026-12-18', [$this->g('G2')->id => 8], $g1->id);

        // Hari 2 (yang dilihat): G1 30 kg baru + 8 kg limpahan + top-up 5 kg
        $dist->distributeMorning('2026-12-19', [$g1->id => 30]);
        $dist->topUp($g1, '2026-12-19', 5, 'ramai');
        $closing->close('2026-12-19', [$g1->id => 3], $g1->id);

        SupportMaterialUsage::create(['cart_id' => $g1->id, 'usage_date' => '2026-12-19', 'material_name' => 'Sosis', 'quantity' => 2, 'unit' => 'bungkus', 'total_cost' => 10000]);
        DB::table('orders')->insert(['cashier_id' => 2, 'payment_method' => 'cash', 'status' => 'paid', 'total' => 900000, 'paid_at' => '2026-12-19 03:00:00']);
        DB::table('orders')->insert(['cashier_id' => 2, 'payment_method' => 'qris', 'status' => 'paid', 'total' => 300000, 'paid_at' => '2026-12-19 05:00:00']);
        DB::table('expenses')->insert(['user_id' => 2, 'amount' => 15000, 'description' => 'Beli es batu', 'created_at' => '2026-12-19 04:00:00']);

        $res = $this->actingAs($this->owner)->get("/carts/{$g1->id}/daily?date=2026-12-19");

        $res->assertOk()
            ->assertSee('Stok siap jual')
            ->assertSee('43 kg')                // 30 + 5 top-up + 8 limpahan
            ->assertSee('Rp1.200.000')          // omzet 900k + 300k
            ->assertSee('Beli es batu')
            ->assertSee('Sosis')
            ->assertSee('ramai')
            ->assertSee('Hari sebelumnya')
            ->assertDontSee('belum di-closing');

        // HPP kentang = (30+5)*12.000 + limpahan 96.000 - sisa 3 kg * 12.000
        $res->assertSee('Rp'.number_format(35 * 12000 + 96000 - 36000, 0, ',', '.'));
    }

    public function test_daily_detail_for_empty_day_and_bad_date_still_renders(): void
    {
        $g4 = $this->g('G4');

        $this->actingAs($this->owner)->get("/carts/{$g4->id}/daily?date=2026-01-05")
            ->assertOk()->assertSee('belum di-closing')->assertSee('Tidak ada pengambilan');

        $this->get("/carts/{$g4->id}/daily?date=bukan-tanggal")->assertOk();
        $this->get('/carts/999/daily')->assertNotFound();
    }

    public function test_daily_detail_requires_owner(): void
    {
        $this->actingAs(User::find(2))->get('/carts/1/daily')->assertRedirect(route('login'));
    }

    public function test_rupiah_inputs_use_thousand_separator_directive(): void
    {
        $p = (new PotatoStockService)->recordPurchase(['purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'S', 'qty_kg' => 10, 'price_per_kg' => 12000, 'payment_type' => 'credit']);

        $this->actingAs($this->owner);
        $this->get('/purchases/create')->assertSee('x-rupiah', false);
        $this->get("/purchases/{$p->id}")->assertSee('x-rupiah', false);
        $this->get('/support-materials')->assertSee('x-rupiah', false);
    }

    public function test_server_accepts_formatted_rupiah_as_backup_when_js_is_off(): void
    {
        $this->actingAs($this->owner)->post('/purchases', [
            'purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'S',
            'qty_kg' => 700, 'price_per_kg' => '12.500', 'payment_type' => 'credit',
        ])->assertSessionHasNoErrors();
        $p = PotatoPurchase::firstOrFail();
        $this->assertSame(12500, $p->price_per_kg);
        $this->assertSame(8750000, $p->total_cost);

        $this->post("/purchases/{$p->id}/payments", ['paid_date' => '2026-12-16', 'amount' => '3.000.000'])->assertSessionHasNoErrors();
        $this->assertSame(3000000, (int) $p->payments()->sum('amount'));

        $this->post('/support-materials', [
            'usage_date' => '2026-12-16', 'cart_id' => $this->g('G1')->id, 'material_name' => 'Sosis',
            'quantity' => 1, 'unit' => 'bungkus', 'total_cost' => 'Rp 50.000',
        ])->assertSessionHasNoErrors();
        $this->assertSame(50000, (int) SupportMaterialUsage::value('total_cost'));
    }

    public function test_purchase_form_repopulates_old_price_without_separators(): void
    {
        $res = $this->actingAs($this->owner)->from('/purchases/create')->post('/purchases', [
            'purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => '', 'qty_kg' => 700,
            'price_per_kg' => '12.500', 'payment_type' => 'credit',
        ]);
        $res->assertSessionHasErrors('supplier_name');
        $this->followRedirects($res)->assertSee('value="12500"', false);
    }
}
