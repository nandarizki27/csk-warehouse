<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $svc): View
    {
        $v = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $from = $v['from'] ?? Fmt::today();
        $to = $v['to'] ?? $from;

        if (Carbon::parse($from)->diffInDays(Carbon::parse($to)) >= ReportService::MAX_DAYS) {
            $from = Carbon::parse($to)->subDays(ReportService::MAX_DAYS - 1)->toDateString();
        }

        $today = Carbon::parse(Fmt::today());

        return view('reports.index', $svc->range($from, $to) + [
            'presets' => [
                'Hari ini' => [$today->toDateString(), $today->toDateString()],
                'Kemarin' => [$today->copy()->subDay()->toDateString(), $today->copy()->subDay()->toDateString()],
                '7 hari' => [$today->copy()->subDays(6)->toDateString(), $today->toDateString()],
                'Bulan ini' => [$today->copy()->startOfMonth()->toDateString(), $today->toDateString()],
            ],
        ]);
    }
}
