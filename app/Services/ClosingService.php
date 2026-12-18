<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\DailyDistribution;
use App\Models\DailyLeftover;
use App\Models\LeftoverConsolidation;
use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Closing harian: input sisa per gerobak, pooling 4 gerobak, limpahan ke 1 gerobak besok.
 *
 * HPP opsi (b): sisa dibawa DENGAN nilainya.
 *   stok siap jual gerobak = kg keluar gudang hari itu + sisa limpahan masuk
 *   nilai sisa gerobak     = sisa kg x (nilai pool / kg pool)  (rata-rata tertimbang)
 *   HPP kentang harian     = nilai keluar gudang + nilai limpahan masuk - nilai sisa
 * Kuota harian tetap TIDAK dikurangi oleh limpahan.
 */
class ClosingService
{
    /**
     * Posisi stok tiap gerobak pada $date (sebelum/sesudah closing).
     * $all = sertakan juga gerobak nonaktif tanpa aktivitas.
     *
     * @return Collection<int, object>
     */
    public function snapshot(string $date, bool $all = false): Collection
    {
        $dists = DailyDistribution::whereDate('distribution_date', $date)->get()->groupBy('cart_id');
        $carries = LeftoverConsolidation::whereDate('target_date', $date)->get()->groupBy('target_cart_id');
        $lefts = DailyLeftover::whereDate('business_date', $date)->get()->keyBy('cart_id');

        return Cart::orderBy('code')->get()->map(function (Cart $c) use ($dists, $carries, $lefts) {
            $d = $dists->get($c->id, collect());
            $cr = $carries->get($c->id, collect());

            $recvKg = (float) $d->sum('qty_kg');
            $recvCost = (int) $d->sum('total_cost');
            $carryKg = (float) $cr->sum('total_kg');
            $carryCost = (int) $cr->sum('total_cost');
            $poolKg = round($recvKg + $carryKg, 2);
            $poolCost = $recvCost + $carryCost;

            return (object) [
                'cart' => $c,
                'received_kg' => $recvKg, 'received_cost' => $recvCost,
                'carry_kg' => $carryKg, 'carry_cost' => $carryCost,
                'pool_kg' => $poolKg, 'pool_cost' => $poolCost,
                'unit_cost' => $poolKg > 0 ? $poolCost / $poolKg : 0.0,
                'leftover' => $lefts->get($c->id),
            ];
        })->filter(fn ($r) => $all || $r->cart->is_active || $r->pool_kg > 0 || $r->leftover)->values();
    }

    public function isClosed(string $date): bool
    {
        return DailyLeftover::whereDate('business_date', $date)->exists();
    }

    /**
     * @param  array<int|string, float|int|string|null>  $leftoverByCart  cart_id => sisa kg
     */
    public function close(string $date, array $leftoverByCart, ?int $targetCartId, ?string $targetDate = null): ?LeftoverConsolidation
    {
        $targetDate ??= Carbon::parse($date)->addDay()->toDateString();

        return DB::transaction(function () use ($date, $leftoverByCart, $targetCartId, $targetDate) {
            $existing = LeftoverConsolidation::whereDate('business_date', $date)->first();
            if ($existing && $this->isClosed($existing->target_date->toDateString())) {
                throw new DomainException('Closing ulang tidak bisa: tanggal tujuan limpahan ('.$existing->target_date->format('d M Y').') sudah di-closing.');
            }

            $totalKg = 0;
            $totalCost = 0;
            foreach ($this->snapshot($date) as $r) {
                $left = round((float) ($leftoverByCart[$r->cart->id] ?? 0), 2);
                if ($left < 0 || $left > $r->pool_kg + 0.0001) {
                    throw new DomainException("Sisa {$r->cart->code} ({$left} kg) melebihi stok siap jual ({$r->pool_kg} kg).");
                }
                $cost = (int) round($left * $r->unit_cost);

                $row = DailyLeftover::whereDate('business_date', $date)->where('cart_id', $r->cart->id)->first();
                $row
                    ? $row->update(['leftover_kg' => $left, 'leftover_cost' => $cost])
                    : DailyLeftover::create(['cart_id' => $r->cart->id, 'business_date' => $date, 'leftover_kg' => $left, 'leftover_cost' => $cost]);

                $totalKg += $left;
                $totalCost += $cost;
            }
            $totalKg = round($totalKg, 2);

            if ($totalKg <= 0) {
                $existing?->delete();

                return null;
            }

            $target = $targetCartId ? Cart::find($targetCartId) : null;
            if (! $target || ! $target->is_active) {
                throw new DomainException('Pilih 1 gerobak aktif sebagai tujuan limpahan sisa.');
            }
            if (Carbon::parse($targetDate)->lte(Carbon::parse($date))) {
                throw new DomainException('Tanggal limpahan harus setelah tanggal closing.');
            }
            if ($this->isClosed($targetDate)) {
                throw new DomainException('Tanggal tujuan limpahan sudah di-closing.');
            }

            $attrs = ['total_kg' => $totalKg, 'total_cost' => $totalCost, 'target_cart_id' => $target->id, 'target_date' => $targetDate];

            if ($existing) {
                $existing->update($attrs);

                return $existing;
            }

            return LeftoverConsolidation::create($attrs + ['business_date' => $date]);
        });
    }
}
