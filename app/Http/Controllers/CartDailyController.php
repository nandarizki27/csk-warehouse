<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\DailyDistribution;
use App\Models\LeftoverConsolidation;
use App\Models\Pos\PosExpense;
use App\Models\SupportMaterialUsage;
use App\Services\ClosingService;
use App\Services\ReportService;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Rincian satu hari untuk satu gerobak: alur kentang, batch FIFO, bahan, omzet POS, laba. */
class CartDailyController extends Controller
{
    public function __invoke(Request $request, Cart $cart, ClosingService $closing, ReportService $report): View
    {
        $d = $request->query('date');
        $date = $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : Fmt::today();

        $flow = $closing->snapshot($date, true)->firstWhere('cart.id', $cart->id);
        $pl = $report->range($date, $date)['rows']->firstWhere('cart.id', $cart->id);

        [$utcStart, $utcEnd] = Fmt::utcRange($date, $date);

        $day = Carbon::parse($date);

        return view('carts.daily', [
            'cart' => $cart->load('user'),
            'date' => $date,
            'prev' => $day->copy()->subDay()->toDateString(),
            'next' => $day->copy()->addDay()->toDateString(),
            'flow' => $flow,
            'pl' => $pl,
            'closed' => $flow->leftover !== null,
            'dists' => DailyDistribution::with('allocations.purchase')->where('cart_id', $cart->id)
                ->whereDate('distribution_date', $date)->orderBy('id')->get(),
            'support' => SupportMaterialUsage::where('cart_id', $cart->id)->whereDate('usage_date', $date)->orderBy('id')->get(),
            'expenses' => PosExpense::where('user_id', $cart->user_id)->whereBetween('created_at', [$utcStart, $utcEnd])->orderBy('created_at')->get(),
            'carryFrom' => LeftoverConsolidation::where('target_cart_id', $cart->id)->whereDate('target_date', $date)->first(),
            'spill' => LeftoverConsolidation::with('targetCart')->whereDate('business_date', $date)->first(),
        ]);
    }
}
