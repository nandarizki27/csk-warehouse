<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePotatoPurchaseRequest;
use App\Models\PotatoPurchase;
use App\Services\PotatoStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PotatoPurchaseController extends Controller
{
    public function index(PotatoStockService $stock): View
    {
        return view('purchases.index', [
            'purchases' => PotatoPurchase::with('payments')->latest('purchase_date')->latest('id')->paginate(15),
            'stockKg' => $stock->availableKg(),
        ]);
    }

    public function create(): View
    {
        return view('purchases.create');
    }

    public function store(StorePotatoPurchaseRequest $request, PotatoStockService $stock): RedirectResponse
    {
        $purchase = $stock->recordPurchase($request->validated());

        return redirect()->route('purchases.show', $purchase)->with('status', 'Kulakan tersimpan sebagai batch stok baru.');
    }

    public function show(PotatoPurchase $purchase): View
    {
        return view('purchases.show', ['purchase' => $purchase->load(['payments' => fn ($q) => $q->orderBy('paid_date')->orderBy('id')])]);
    }
}
