<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\DailyDistribution;
use App\Models\SupportMaterialUsage;
use App\Services\DistributionService;
use App\Services\PotatoStockService;
use App\Support\Fmt;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DistributionController extends Controller
{
    public function index(Request $request, PotatoStockService $stock): View
    {
        $date = $this->date($request->query('date'));
        $carts = Cart::orderBy('code')->get();

        $dists = DailyDistribution::with('cart')->whereDate('distribution_date', $date)->orderBy('id')->get();
        $support = SupportMaterialUsage::whereDate('usage_date', $date)->get()->groupBy('cart_id');

        $rows = $carts->map(function (Cart $c) use ($dists, $support) {
            $mine = $dists->where('cart_id', $c->id);

            return (object) [
                'cart' => $c,
                'morning' => (float) $mine->where('type', 'morning')->sum('qty_kg'),
                'topup' => (float) $mine->where('type', 'topup')->sum('qty_kg'),
                'kg' => (float) $mine->sum('qty_kg'),
                'cost' => (int) $mine->sum('total_cost'),
                'support' => (int) ($support[$c->id] ?? collect())->sum('total_cost'),
                'hasMorning' => $mine->where('type', 'morning')->isNotEmpty(),
            ];
        });

        return view('distributions.index', [
            'date' => $date,
            'rows' => $rows,
            'dists' => $dists,
            'stockKg' => $stock->availableKg(),
            'carts' => $carts->where('is_active', true),
        ]);
    }

    public function storeMorning(Request $request, DistributionService $svc): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'qty' => ['required', 'array'],
            'qty.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ], [], ['qty.*' => 'jumlah kg']);

        try {
            $made = $svc->distributeMorning($data['date'], $data['qty']);
        } catch (DomainException|InsufficientStockException $e) {
            return back()->withInput()->withErrors(['qty' => $e->getMessage()]);
        }

        return redirect()->route('distributions.index', ['date' => $data['date']])
            ->with('status', 'Distribusi pagi tercatat untuk '.$made->count().' gerobak ('.Fmt::kg($made->sum('qty_kg')).').');
    }

    public function storeTopUp(Request $request, DistributionService $svc): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'cart_id' => ['required', 'exists:wh_carts,id'],
            'qty_kg' => ['required', 'numeric', 'min:0.01', 'max:9999'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], ['qty_kg' => 'jumlah kg', 'cart_id' => 'gerobak']);

        try {
            $svc->topUp(Cart::findOrFail($data['cart_id']), $data['date'], (float) $data['qty_kg'], $data['note'] ?? null);
        } catch (DomainException|InsufficientStockException $e) {
            return back()->withInput()->withErrors(['qty_kg' => $e->getMessage()]);
        }

        return redirect()->route('distributions.index', ['date' => $data['date']])->with('status', 'Top-up tercatat.');
    }

    public function destroy(DailyDistribution $distribution, DistributionService $svc): RedirectResponse
    {
        $date = $distribution->distribution_date->toDateString();
        $svc->void($distribution);

        return redirect()->route('distributions.index', ['date' => $date])->with('status', 'Distribusi dibatalkan, stok dikembalikan ke gudang.');
    }

    private function date(?string $d): string
    {
        return $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : Fmt::today();
    }
}
