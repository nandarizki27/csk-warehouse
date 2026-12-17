<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCartRequest;
use App\Models\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Master 4 gerobak: tidak ada tambah/hapus (dipetakan ke user cabang POS), hanya edit kuota & status. */
class CartController extends Controller
{
    public function index(): View
    {
        return view('carts.index', ['carts' => Cart::with('user')->orderBy('code')->get()]);
    }

    public function edit(Cart $cart): View
    {
        return view('carts.edit', ['cart' => $cart->load('user')]);
    }

    public function update(UpdateCartRequest $request, Cart $cart): RedirectResponse
    {
        $cart->update([
            'name' => $request->validated('name'),
            'daily_quota_kg' => $request->validated('daily_quota_kg'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('carts.index')->with('status', "Gerobak {$cart->code} diperbarui.");
    }
}
