<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\DailyDistribution;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Distribusi kentang Gudang Pusat -> gerobak (pagi sesuai kuota & top-up darurat).
 * Setiap distribusi memotong stok secara FIFO dan menyimpan jejak batch (wh_stock_allocations).
 */
class DistributionService
{
    public function __construct(private PotatoStockService $stock) {}

    /**
     * Distribusi pagi untuk beberapa gerobak sekaligus (atomik: gagal satu = batal semua).
     *
     * @param  array<int|string, float|int|string|null>  $qtyByCart  cart_id => kg (0/kosong dilewati)
     * @return Collection<int, DailyDistribution>
     */
    public function distributeMorning(string $date, array $qtyByCart): Collection
    {
        return DB::transaction(function () use ($date, $qtyByCart) {
            $out = collect();

            foreach ($qtyByCart as $cartId => $kg) {
                $kg = round((float) $kg, 2);
                if ($kg <= 0) {
                    continue;
                }

                $cart = Cart::findOrFail($cartId);
                $this->assertActive($cart);

                $exists = DailyDistribution::where('cart_id', $cart->id)
                    ->whereDate('distribution_date', $date)->where('type', 'morning')->exists();
                if ($exists) {
                    throw new DomainException("Gerobak {$cart->code} sudah menerima distribusi pagi pada tanggal ini.");
                }

                $out->push($this->create($cart, $date, $kg, 'morning', null));
            }

            if ($out->isEmpty()) {
                throw new DomainException('Isi jumlah kg minimal untuk satu gerobak.');
            }

            return $out;
        });
    }

    /** Top-up darurat tengah hari dari Gudang Pusat ke 1 gerobak. */
    public function topUp(Cart $cart, string $date, float $kg, ?string $note = null): DailyDistribution
    {
        $kg = round($kg, 2);
        if ($kg <= 0) {
            throw new DomainException('Jumlah top-up harus lebih dari 0 kg.');
        }
        $this->assertActive($cart);

        return DB::transaction(fn () => $this->create($cart, $date, $kg, 'topup', $note));
    }

    /** Batalkan distribusi (salah input): stok kembali ke batch asalnya. */
    public function void(DailyDistribution $distribution): void
    {
        DB::transaction(function () use ($distribution) {
            $allocations = $distribution->allocations()->get();
            $this->stock->restore($allocations);
            $distribution->allocations()->delete();
            $distribution->delete();
        });
    }

    private function create(Cart $cart, string $date, float $kg, string $type, ?string $note): DailyDistribution
    {
        $dist = DailyDistribution::create([
            'cart_id' => $cart->id, 'distribution_date' => $date, 'type' => $type,
            'qty_kg' => $kg, 'total_cost' => 0, 'note' => $note,
        ]);

        $result = $this->stock->consume($kg); // lempar InsufficientStockException bila kurang
        foreach ($result['allocations'] as $a) {
            $dist->allocations()->create([
                'potato_purchase_id' => $a['purchase_id'], 'qty_kg' => $a['qty_kg'], 'unit_cost' => $a['unit_cost'],
            ]);
        }
        $dist->update(['total_cost' => $result['total_cost']]);

        return $dist;
    }

    private function assertActive(Cart $cart): void
    {
        if (! $cart->is_active) {
            throw new DomainException("Gerobak {$cart->code} sedang nonaktif.");
        }
    }
}
