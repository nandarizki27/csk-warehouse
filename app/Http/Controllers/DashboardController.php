<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\PotatoPurchase;
use App\Models\SupplierPayment;
use App\Services\PotatoStockService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PotatoStockService $stock): View
    {
        $batches = PotatoPurchase::fifo()->get();
        $stockValue = (int) round($batches->sum(fn ($b) => $b->remaining_kg * $b->price_per_kg));

        $credit = PotatoPurchase::where('payment_type', 'credit')->sum('total_cost');
        $paidOnCredit = SupplierPayment::whereHas('purchase', fn ($q) => $q->where('payment_type', 'credit'))->sum('amount');

        return view('dashboard', [
            'stockKg' => $stock->availableKg(),
            'stockValue' => $stockValue,
            'debt' => max(0, (int) $credit - (int) $paidOnCredit),
            'batches' => $batches,
            'carts' => Cart::with('user')->orderBy('code')->get(),
            'quotaTotal' => Cart::where('is_active', true)->sum('daily_quota_kg'),
        ]);
    }
}
