<?php

namespace Tests\Unit;

use App\Exceptions\InsufficientStockException;
use App\Models\PotatoPurchase;
use App\Services\PotatoStockService;
use InvalidArgumentException;
use Tests\TestCase;

class PotatoStockServiceTest extends TestCase
{
    private PotatoStockService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
        $this->svc = new PotatoStockService;
    }

    private function buy(string $date, float $kg, int $price, string $pay = 'credit', string $type = 'weekly'): PotatoPurchase
    {
        return $this->svc->recordPurchase([
            'purchase_date' => $date, 'type' => $type, 'supplier_name' => 'Supplier Utama',
            'qty_kg' => $kg, 'price_per_kg' => $price, 'payment_type' => $pay,
        ]);
    }

    public function test_credit_purchase_creates_unpaid_batch(): void
    {
        $p = $this->buy('2026-12-14', 700, 12500);

        $this->assertSame(8750000, $p->total_cost);
        $this->assertSame('unpaid', $p->payment_status);
        $this->assertEquals(700, $p->remaining_kg);
        $this->assertCount(0, $p->payments);
    }

    public function test_cash_purchase_is_paid_with_one_payment_row(): void
    {
        $p = $this->buy('2026-12-15', 20, 14000, 'cash', 'retail')->load('payments');

        $this->assertSame('paid', $p->payment_status);
        $this->assertCount(1, $p->payments);
        $this->assertSame(0, $p->outstanding);
    }

    public function test_installments_move_status_unpaid_partial_paid(): void
    {
        $p = $this->buy('2026-12-14', 100, 10000); // 1.000.000

        $this->svc->recordPayment($p, 400000, '2026-12-16');
        $this->assertSame('partial', $p->fresh()->payment_status);

        $this->svc->recordPayment($p, 600000, '2026-12-18');
        $fresh = $p->fresh()->load('payments');
        $this->assertSame('paid', $fresh->payment_status);
        $this->assertSame(0, $fresh->outstanding);
    }

    public function test_overpayment_is_rejected(): void
    {
        $p = $this->buy('2026-12-14', 10, 10000); // 100.000
        $this->expectException(InvalidArgumentException::class);
        $this->svc->recordPayment($p, 100001, '2026-12-16');
    }

    public function test_consume_is_fifo_and_costs_each_batch_at_its_own_price(): void
    {
        $old = $this->buy('2026-12-07', 10, 10000);   // batch tua
        $new = $this->buy('2026-12-14', 100, 12000);  // batch baru

        $r = $this->svc->consume(30); // 10 kg @10.000 + 20 kg @12.000

        $this->assertSame(10 * 10000 + 20 * 12000, $r['total_cost']);
        $this->assertSame(
            [[$old->id, 10.0, 10000], [$new->id, 20.0, 12000]],
            array_map(fn ($a) => [$a['purchase_id'], $a['qty_kg'], $a['unit_cost']], $r['allocations'])
        );
        $this->assertEquals(0, $old->fresh()->remaining_kg);
        $this->assertEquals(80, $new->fresh()->remaining_kg);
        $this->assertEquals(80.0, $this->svc->availableKg());
    }

    public function test_consume_supports_decimal_kg_without_float_drift(): void
    {
        $this->buy('2026-12-14', 1, 10000);
        foreach (range(1, 10) as $_) {
            $this->svc->consume(0.1);
        }
        $this->assertEquals(0.0, $this->svc->availableKg());
    }

    public function test_insufficient_stock_throws_and_changes_nothing(): void
    {
        $p = $this->buy('2026-12-14', 10, 10000);

        try {
            $this->svc->consume(10.01);
            $this->fail('Seharusnya melempar InsufficientStockException');
        } catch (InsufficientStockException $e) {
            $this->assertStringContainsString('tidak cukup', $e->getMessage());
        }
        $this->assertEquals(10, $p->fresh()->remaining_kg);
    }
}
