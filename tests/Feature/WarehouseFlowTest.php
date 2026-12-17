<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\PotatoPurchase;
use App\Models\User;
use Database\Seeders\WhCartSeeder;
use Tests\TestCase;

class WarehouseFlowTest extends TestCase
{
    private $owner;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => null, 2 => 'Cabang Utama', 3 => 'Cabang 2', 4 => 'Cabang 3', 5 => 'Cabang 4'] as $id => $b) {
            $u = $this->makeUser(['id' => $id, 'email' => "e$id@demo.test", 'branch_name' => $b]);
            $id === 1 && $this->owner = $u;
        }
        $this->artisan('migrate');
        $this->seed(WhCartSeeder::class);
    }

    public function test_all_pages_render_for_owner(): void
    {
        $p = PotatoPurchase::create([
            'purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'S', 'qty_kg' => 700,
            'remaining_kg' => 700, 'price_per_kg' => 12000, 'total_cost' => 8400000,
            'payment_type' => 'credit', 'payment_status' => 'unpaid',
        ]);

        foreach (['/dashboard', '/carts', '/carts/1/edit', '/purchases', '/purchases/create', "/purchases/{$p->id}", '/debts'] as $url) {
            $this->actingAs($this->owner)->get($url)->assertOk();
        }
    }

    public function test_cashier_cannot_reach_warehouse_pages(): void
    {
        $cashier = User::find(2);
        foreach (['/carts', '/purchases', '/debts'] as $url) {
            $this->actingAs($cashier)->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_owner_can_update_cart_quota(): void
    {
        $cart = Cart::where('code', 'G1')->first();

        $this->actingAs($this->owner)->put("/carts/{$cart->id}", ['name' => 'Gerobak 1', 'daily_quota_kg' => 35])
            ->assertRedirect('/carts');

        $this->assertEquals(35, $cart->fresh()->daily_quota_kg);
        $this->assertFalse($cart->fresh()->is_active); // checkbox tidak dikirim => nonaktif
    }

    public function test_purchase_then_installments_flow(): void
    {
        $this->actingAs($this->owner)->post('/purchases', [
            'purchase_date' => '2026-12-14', 'type' => 'weekly', 'supplier_name' => 'Supplier Utama',
            'qty_kg' => 700, 'price_per_kg' => 12500, 'payment_type' => 'credit',
        ])->assertRedirect();

        $p = PotatoPurchase::firstOrFail();
        $this->assertSame(8750000, $p->total_cost);

        $this->post("/purchases/{$p->id}/payments", ['paid_date' => '2026-12-16', 'amount' => 3000000])
            ->assertRedirect("/purchases/{$p->id}");
        $this->assertSame('partial', $p->fresh()->payment_status);

        $this->post("/purchases/{$p->id}/payments", ['paid_date' => '2026-12-17', 'amount' => 9999999])
            ->assertSessionHasErrors('amount');

        $this->get('/debts')->assertOk()->assertSee('Rp5.750.000');
    }

    public function test_purchase_validation(): void
    {
        $this->actingAs($this->owner)->post('/purchases', ['qty_kg' => 0, 'type' => 'x'])
            ->assertSessionHasErrors(['purchase_date', 'type', 'supplier_name', 'qty_kg', 'price_per_kg', 'payment_type']);
    }
}
