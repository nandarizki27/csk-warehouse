<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\PotatoPurchase;
use App\Models\StockAllocation;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Stok gudang pusat berbasis batch kulakan + HPP FIFO + hutang supplier.
 * Kg dihitung dalam satuan 0,01 kg (integer) agar bebas error floating point.
 */
class PotatoStockService
{
    /** Catat kulakan baru sebagai 1 batch. Tunai => otomatis lunas (1 baris pembayaran). */
    public function recordPurchase(array $d): PotatoPurchase
    {
        return DB::transaction(function () use ($d) {
            $qty = round((float) $d['qty_kg'], 2);
            $price = (int) $d['price_per_kg'];
            $total = (int) round($qty * $price);
            $cash = $d['payment_type'] === 'cash';

            $purchase = PotatoPurchase::create([
                'purchase_date' => $d['purchase_date'],
                'type' => $d['type'],
                'supplier_name' => $d['supplier_name'],
                'qty_kg' => $qty,
                'remaining_kg' => $qty,
                'price_per_kg' => $price,
                'total_cost' => $total,
                'payment_type' => $d['payment_type'],
                'payment_status' => $cash ? 'paid' : 'unpaid',
                'note' => $d['note'] ?? null,
            ]);

            if ($cash) {
                $purchase->payments()->create([
                    'paid_date' => $d['purchase_date'],
                    'amount' => $total,
                    'note' => 'Pembelian tunai',
                ]);
            }

            return $purchase;
        });
    }

    /** Catat pembayaran/cicilan hutang. Tidak boleh melebihi sisa hutang. */
    public function recordPayment(PotatoPurchase $purchase, int $amount, string $paidDate, ?string $note = null): SupplierPayment
    {
        return DB::transaction(function () use ($purchase, $amount, $paidDate, $note) {
            $p = PotatoPurchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail()->load('payments');

            if ($amount < 1) {
                throw new InvalidArgumentException('Nominal pembayaran harus lebih dari 0.');
            }
            if ($amount > $p->outstanding) {
                throw new InvalidArgumentException(
                    'Pembayaran melebihi sisa hutang (sisa Rp'.number_format($p->outstanding, 0, ',', '.').').'
                );
            }

            $payment = $p->payments()->create(['paid_date' => $paidDate, 'amount' => $amount, 'note' => $note]);

            $paid = $p->paid_amount + $amount;
            $p->update(['payment_status' => $paid >= $p->total_cost ? 'paid' : 'partial']);

            return $payment;
        });
    }

    /** Total sisa stok gudang (kg). */
    public function availableKg(): float
    {
        return (float) PotatoPurchase::where('remaining_kg', '>', 0)->sum('remaining_kg');
    }

    /**
     * Ambil $kg dari batch tertua (FIFO) dan kurangi remaining_kg.
     * HARUS dipanggil di dalam transaksi pemanggil (distribusi/top-up).
     *
     * @return array{allocations: list<array{purchase_id:int, qty_kg:float, unit_cost:int}>, total_cost:int}
     *
     * @throws InsufficientStockException
     */
    public function consume(float $kg): array
    {
        $need = (int) round($kg * 100);
        if ($need <= 0) {
            throw new InvalidArgumentException('Jumlah kg harus lebih dari 0.');
        }

        $batches = PotatoPurchase::fifo()->lockForUpdate()->get();
        $have = (int) $batches->sum(fn ($b) => (int) round($b->remaining_kg * 100));
        if ($have < $need) {
            throw new InsufficientStockException($need / 100, $have / 100);
        }

        $allocations = [];
        $total = 0;
        foreach ($batches as $b) {
            if ($need === 0) {
                break;
            }
            $avail = (int) round($b->remaining_kg * 100);
            $take = min($avail, $need);
            $cost = (int) round($take / 100 * $b->price_per_kg);

            $b->update(['remaining_kg' => ($avail - $take) / 100]);
            $allocations[] = ['purchase_id' => $b->id, 'qty_kg' => $take / 100.0, 'unit_cost' => (int) $b->price_per_kg];
            $total += $cost;
            $need -= $take;
        }

        return ['allocations' => $allocations, 'total_cost' => $total];
    }

    /**
     * Kembalikan kg ke batch asalnya (pembatalan distribusi). Pasangan dari consume().
     * HARUS dipanggil di dalam transaksi pemanggil.
     *
     * @param  iterable<StockAllocation>  $allocations
     */
    public function restore(iterable $allocations): void
    {
        foreach ($allocations as $a) {
            $batch = PotatoPurchase::whereKey($a->potato_purchase_id)->lockForUpdate()->firstOrFail();
            $batch->update([
                'remaining_kg' => ((int) round($batch->remaining_kg * 100) + (int) round($a->qty_kg * 100)) / 100,
            ]);
        }
    }
}
