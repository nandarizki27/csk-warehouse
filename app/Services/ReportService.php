<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\DailyDistribution;
use App\Models\DailyLeftover;
use App\Models\LeftoverConsolidation;
use App\Models\Pos\PosExpense;
use App\Models\Pos\PosOrder;
use App\Models\PotatoPurchase;
use App\Models\SupplierPayment;
use App\Models\SupportMaterialUsage;
use App\Support\Fmt;
use Carbon\Carbon;

/**
 * Laporan laba rugi bersih per gerobak:
 *   Omzet POS (tunai + QRIS, status paid) - HPP kentang - bahan pendukung - kas kecil.
 * Tanggal bisnis = WIB; kolom waktu POS tersimpan UTC sehingga rentang dikonversi.
 */
class ReportService
{
    public const MAX_DAYS = 62;

    public function range(string $from, string $to): array
    {
        $start = Carbon::parse($from, Fmt::TZ)->startOfDay();
        $end = Carbon::parse($to, Fmt::TZ)->endOfDay();
        $utcStart = $start->copy()->utc();
        $utcEnd = $end->copy()->utc();

        $carts = Cart::with('user')->orderBy('code')->get();
        $userIds = $carts->pluck('user_id');

        // Waktu bayar = paid_at; bila POS lupa mengisinya, pakai created_at agar omzet tidak hilang diam-diam.
        $orders = PosOrder::whereIn('cashier_id', $userIds)->where('status', 'paid')
            ->where(fn ($q) => $q
                ->whereBetween('paid_at', [$utcStart, $utcEnd])
                ->orWhere(fn ($q2) => $q2->whereNull('paid_at')->whereBetween('created_at', [$utcStart, $utcEnd])))
            ->selectRaw('cashier_id, payment_method, sum(total) as omzet, count(*) as trx')
            ->groupBy('cashier_id', 'payment_method')->get();
        $petty = PosExpense::whereIn('user_id', $userIds)->whereBetween('created_at', [$utcStart, $utcEnd])
            ->selectRaw('user_id, sum(amount) as total')->groupBy('user_id')->pluck('total', 'user_id');

        $recv = DailyDistribution::whereRaw('date(distribution_date) between ? and ?', [$from, $to])
            ->selectRaw('cart_id, sum(total_cost) as c, sum(qty_kg) as kg')->groupBy('cart_id')->get()->keyBy('cart_id');
        $carry = LeftoverConsolidation::whereRaw('date(target_date) between ? and ?', [$from, $to])
            ->selectRaw('target_cart_id, sum(total_cost) as c')->groupBy('target_cart_id')->pluck('c', 'target_cart_id');
        $out = DailyLeftover::whereRaw('date(business_date) between ? and ?', [$from, $to])
            ->selectRaw('cart_id, sum(leftover_cost) as c')->groupBy('cart_id')->pluck('c', 'cart_id');
        $support = SupportMaterialUsage::whereRaw('date(usage_date) between ? and ?', [$from, $to])
            ->selectRaw('cart_id, sum(total_cost) as c')->groupBy('cart_id')->pluck('c', 'cart_id');

        // Hari yang ada distribusi tetapi belum di-closing (nilai sisa belum terhitung)
        $closed = DailyLeftover::whereRaw('date(business_date) between ? and ?', [$from, $to])->get()
            ->map(fn ($l) => $l->cart_id.'|'.$l->business_date->toDateString())->flip();
        $unclosed = DailyDistribution::whereRaw('date(distribution_date) between ? and ?', [$from, $to])->get()
            ->map(fn ($d) => $d->cart_id.'|'.$d->distribution_date->toDateString())->unique()
            ->reject(fn ($k) => $closed->has($k))->count();

        $rows = $carts->map(function (Cart $c) use ($orders, $petty, $recv, $carry, $out, $support) {
            $mine = $orders->where('cashier_id', $c->user_id);
            $cash = (int) $mine->where('payment_method', 'cash')->sum('omzet');
            $qris = (int) $mine->where('payment_method', 'qris')->sum('omzet');
            $potato = (int) ($recv[$c->id]->c ?? 0) + (int) ($carry[$c->id] ?? 0) - (int) ($out[$c->id] ?? 0);
            $sup = (int) ($support[$c->id] ?? 0);
            $kas = (int) ($petty[$c->user_id] ?? 0);
            $omzet = $cash + $qris;

            return (object) [
                'cart' => $c, 'trx' => (int) $mine->sum('trx'),
                'cash' => $cash, 'qris' => $qris, 'omzet' => $omzet,
                'potato_hpp' => $potato, 'support' => $sup, 'petty' => $kas,
                'hpp' => $potato + $sup, 'profit' => $omzet - $potato - $sup - $kas,
            ];
        });

        $paid = (int) SupplierPayment::whereRaw('date(paid_date) between ? and ?', [$from, $to])
            ->whereHas('purchase', fn ($q) => $q->where('payment_type', 'credit'))->sum('amount');
        $credit = (int) PotatoPurchase::where('payment_type', 'credit')->sum('total_cost');
        $paidAll = (int) SupplierPayment::whereHas('purchase', fn ($q) => $q->where('payment_type', 'credit'))->sum('amount');
        $profit = (int) $rows->sum('profit');

        return [
            'from' => $from, 'to' => $to, 'rows' => $rows,
            'totals' => (object) [
                'omzet' => (int) $rows->sum('omzet'), 'potato_hpp' => (int) $rows->sum('potato_hpp'),
                'support' => (int) $rows->sum('support'), 'petty' => (int) $rows->sum('petty'), 'profit' => $profit,
            ],
            'debt' => (object) [
                'paid_in_range' => $paid, 'outstanding' => max(0, $credit - $paidAll),
                'profit_after_installments' => $profit - $paid,
            ],
            'unclosed' => $unclosed,
        ];
    }
}
