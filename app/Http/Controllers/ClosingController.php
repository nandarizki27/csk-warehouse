<?php

namespace App\Http\Controllers;

use App\Models\LeftoverConsolidation;
use App\Services\ClosingService;
use App\Support\Fmt;
use Carbon\Carbon;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClosingController extends Controller
{
    public function index(Request $request, ClosingService $svc): View
    {
        $d = $request->query('date');
        $date = $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : Fmt::today();
        $snap = $svc->snapshot($date);

        return view('closing.index', [
            'date' => $date,
            'rows' => $snap,
            'closed' => $svc->isClosed($date),
            'consolidation' => LeftoverConsolidation::with('targetCart')->whereDate('business_date', $date)->first(),
            'carts' => $snap->pluck('cart')->where('is_active', true),
            'nextDate' => Carbon::parse($date)->addDay()->toDateString(),
        ]);
    }

    public function store(Request $request, ClosingService $svc): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'left' => ['required', 'array'],
            'left.*' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'target_cart_id' => ['nullable', 'exists:wh_carts,id'],
            'target_date' => ['nullable', 'date_format:Y-m-d'],
        ], [], ['left.*' => 'sisa kg']);

        try {
            $c = $svc->close($data['date'], $data['left'], $data['target_cart_id'] ?? null, $data['target_date'] ?? null);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['left' => $e->getMessage()]);
        }

        $msg = $c
            ? 'Closing tersimpan. Sisa gabungan '.Fmt::kg($c->total_kg).' dilimpahkan ke '.$c->loadMissing('targetCart')->targetCart->code.' ('.$c->target_date->format('d M Y').').'
            : 'Closing tersimpan. Tidak ada sisa untuk dilimpahkan.';

        return redirect()->route('closing.index', ['date' => $data['date']])->with('status', $msg);
    }
}
