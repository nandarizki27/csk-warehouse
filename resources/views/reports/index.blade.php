@php use App\Support\Fmt; @endphp
<x-app-layout title="Laporan Laba Rugi" :subtitle="\Carbon\Carbon::parse($from)->translatedFormat('d M Y').($from !== $to ? ' – '.\Carbon\Carbon::parse($to)->translatedFormat('d M Y') : '')">
    <x-slot name="actions">
        <form method="GET" class="flex items-center gap-2 text-sm">
            <input type="date" name="from" value="{{ $from }}" class="rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
            <span>–</span>
            <input type="date" name="to" value="{{ $to }}" class="rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
            <button class="rounded-lg bg-terra-600 px-3 py-2 font-semibold text-white hover:bg-terra-700">Tampilkan</button>
        </form>
    </x-slot>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($presets as $label => [$f, $t])
            <a href="{{ route('reports.index', ['from' => $f, 'to' => $t]) }}" class="rounded-full border px-3 py-1 text-xs font-semibold {{ $f === $from && $t === $to ? 'border-terra-600 bg-terra-600 text-white' : 'border-gray-300 bg-white text-gray-700 hover:bg-terra-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($unclosed > 0)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            {{ $unclosed }} gerobak-hari belum di-closing, jadi nilai sisa belum dikurangkan dari HPP (laba bisa terlihat lebih kecil). <a class="font-semibold underline" href="{{ route('closing.index') }}">Buka closing</a>
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Omzet POS" :value="Fmt::rp($totals->omzet)" hint="Tunai + QRIS (lunas)" />
        <x-stat label="HPP Bahan Baku" :value="Fmt::rp($totals->potato_hpp + $totals->support)" :hint="'Kentang '.Fmt::rp($totals->potato_hpp).' · pendukung '.Fmt::rp($totals->support)" />
        <x-stat label="Kas Kecil Lapak" :value="Fmt::rp($totals->petty)" />
        <x-stat label="Laba Bersih" :value="Fmt::rp($totals->profit)" hint="Omzet − HPP − kas kecil" />
    </div>

    <section class="mt-6 overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3">Gerobak</th><th>Trx</th><th>Tunai</th><th>QRIS</th><th>Omzet</th><th>HPP kentang</th><th>Bahan</th><th>Kas kecil</th><th class="pr-5 text-right">Laba bersih</th></tr>
            </thead>
            <tbody>
            @foreach ($rows as $r)
                <tr class="border-t border-gray-100">
                    <td class="px-5 py-3 font-bold">@if($from === $to)<a class="hover:underline" href="{{ route('carts.daily', [$r->cart, 'date' => $from]) }}">{{ $r->cart->code }}</a>@else{{ $r->cart->code }}@endif <span class="font-normal text-gray-400">{{ $r->cart->user?->branch_name }}</span></td>
                    <td>{{ $r->trx }}</td>
                    <td>{{ Fmt::rp($r->cash) }}</td>
                    <td>{{ Fmt::rp($r->qris) }}</td>
                    <td class="font-semibold">{{ Fmt::rp($r->omzet) }}</td>
                    <td>{{ Fmt::rp($r->potato_hpp) }}</td>
                    <td>{{ Fmt::rp($r->support) }}</td>
                    <td>{{ Fmt::rp($r->petty) }}</td>
                    <td class="pr-5 text-right font-bold {{ $r->profit < 0 ? 'text-red-600' : 'text-green-700' }}">{{ Fmt::rp($r->profit) }}</td>
                </tr>
            @endforeach
            </tbody>
            <tfoot class="border-t-2 border-gray-200 bg-gray-50 font-bold">
                <tr><td class="px-5 py-3">Total</td><td>{{ $rows->sum('trx') }}</td><td>{{ Fmt::rp($rows->sum('cash')) }}</td><td>{{ Fmt::rp($rows->sum('qris')) }}</td><td>{{ Fmt::rp($totals->omzet) }}</td><td>{{ Fmt::rp($totals->potato_hpp) }}</td><td>{{ Fmt::rp($totals->support) }}</td><td>{{ Fmt::rp($totals->petty) }}</td><td class="pr-5 text-right">{{ Fmt::rp($totals->profit) }}</td></tr>
            </tfoot>
        </table>
    </section>

    <section class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-stat label="Cicilan hutang dibayar (periode)" :value="Fmt::rp($debt->paid_in_range)" />
        <x-stat label="Laba setelah cicilan" :value="Fmt::rp($debt->profit_after_installments)" hint="Laba bersih − cicilan periode ini" />
        <x-stat label="Sisa hutang supplier" :value="Fmt::rp($debt->outstanding)" hint="Seluruh kulakan tempo" />
    </section>
</x-app-layout>
