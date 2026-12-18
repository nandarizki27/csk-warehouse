<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\SupportMaterialUsage;
use App\Support\Fmt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Modal bahan pendukung non-kentang: dicatat langsung per gerobak per hari (tanpa stok/hutang). */
class SupportMaterialController extends Controller
{
    public function index(Request $request): View
    {
        $d = $request->query('date');
        $date = $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : Fmt::today();

        $usages = SupportMaterialUsage::with('cart')->whereDate('usage_date', $date)->orderBy('cart_id')->orderBy('id')->get();

        return view('support.index', [
            'date' => $date,
            'usages' => $usages,
            'carts' => Cart::where('is_active', true)->orderBy('code')->get(),
            'byCart' => $usages->groupBy('cart_id')->map->sum('total_cost'),
            'total' => (int) $usages->sum('total_cost'),
            'units' => SupportMaterialUsage::UNITS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['total_cost' => Fmt::digits($request->input('total_cost'))]);

        $data = $request->validate([
            'usage_date' => ['required', 'date_format:Y-m-d'],
            'cart_id' => ['required', 'exists:wh_carts,id'],
            'material_name' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'unit' => ['required', Rule::in(SupportMaterialUsage::UNITS)],
            'total_cost' => ['required', 'integer', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['usage_date' => 'tanggal', 'cart_id' => 'gerobak', 'material_name' => 'nama bahan', 'quantity' => 'jumlah', 'unit' => 'satuan', 'total_cost' => 'biaya modal']);

        SupportMaterialUsage::create($data);

        return redirect()->route('support.index', ['date' => $data['usage_date']])->with('status', 'Bahan pendukung dicatat.');
    }

    public function destroy(SupportMaterialUsage $usage): RedirectResponse
    {
        $date = $usage->usage_date->toDateString();
        $usage->delete();

        return redirect()->route('support.index', ['date' => $date])->with('status', 'Catatan bahan dihapus.');
    }
}
