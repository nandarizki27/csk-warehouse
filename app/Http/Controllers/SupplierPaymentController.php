<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierPaymentRequest;
use App\Models\PotatoPurchase;
use App\Services\PotatoStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use InvalidArgumentException;

class SupplierPaymentController extends Controller
{
    /** Buku besar hutang: semua kulakan tempo + sisa hutang. */
    public function index(): View
    {
        $purchases = PotatoPurchase::with('payments')->where('payment_type', 'credit')
            ->orderByRaw("case payment_status when 'paid' then 1 else 0 end")
            ->orderBy('purchase_date')->orderBy('id')->get();

        return view('debts.index', [
            'purchases' => $purchases,
            'totalDebt' => $purchases->sum->outstanding,
        ]);
    }

    public function store(StoreSupplierPaymentRequest $request, PotatoPurchase $purchase, PotatoStockService $stock): RedirectResponse
    {
        try {
            $stock->recordPayment($purchase, (int) $request->validated('amount'), $request->validated('paid_date'), $request->validated('note'));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('purchases.show', $purchase)->with('status', 'Pembayaran hutang dicatat.');
    }
}
