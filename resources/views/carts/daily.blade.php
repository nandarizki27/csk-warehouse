@php use App\Support\Fmt; $dateLabel = \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y'); @endphp
<x-app-layout :title="'Rincian '.$cart->code.' · '.$cart->user?->branch_name" :subtitle="$dateLabel">
    <x-slot name="actions">
        <div class="flex items-center gap-1 text-sm">
            <a href="{{ route('carts.daily', [$cart, 'date' => $prev]) }}" class="rounded-lg border border-gray-300 px-2.5 py-1.5 hover:bg-terra-50" aria-label="Hari sebelumnya">‹</a>
            <form method="GET"><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-terra-500 focus:ring-terra-500"></form>
            <a href="{{ route('carts.daily', [$cart, 'date' => $next]) }}" class="rounded-lg border border-gray-300 px-2.5 py-1.5 hover:bg-terra-50" aria-label="Hari berikutnya">›</a>
        </div>
    </x-slot>

    @unless ($closed)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Hari ini belum di-closing untuk {{ $cart->code }}: nilai sisa belum dikurangkan dari HPP.
            <a class="font-semibold underline" href="{{ route('closing.index', ['date' => $date]) }}">Buka closing</a>
        </div>
    @endunless

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Omzet POS" :value="Fmt::rp($pl->omzet)" :hint="$pl->trx.' transaksi · tunai '.Fmt::rp($pl->cash).' · QRIS '.Fmt::rp($pl->qris)" />
        <x-stat label="HPP Bahan Baku" :value="Fmt::rp($pl->hpp)" :hint="'Kentang '.Fmt::rp($pl->potato_hpp).' · pendukung '.Fmt::rp($pl->support)" />
        <x-stat label="Kas Kecil Lapak" :value="Fmt::rp($pl->petty)" />
        <x-stat label="Laba Bersih" :value="Fmt::rp($pl->profit)" hint="Omzet − HPP − kas kecil" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        {{-- Alur kentang --}}
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <h2 class="border-b border-gray-100 px-5 py-4 font-semibold">Alur kentang (kg)</h2>
            <dl class="divide-y divide-gray-100 text-sm">
                <div class="flex justify-between px-5 py-2.5"><dt>Distribusi pagi</dt><dd>{{ Fmt::kg($dists->where('type', 'morning')->sum('qty_kg')) }}</dd></div>
                <div class="flex justify-between px-5 py-2.5"><dt>Top-up darurat</dt><dd>{{ Fmt::kg($dists->where('type', 'topup')->sum('qty_kg')) }}</dd></div>
                <div class="flex justify-between px-5 py-2.5"><dt>Limpahan sisa kemarin
                    @if ($carryFrom)<span class="text-xs text-gray-400">(dari closing {{ $carryFrom->business_date->format('d M') }})</span>@endif</dt><dd>{{ Fmt::kg($flow->carry_kg) }}</dd></div>
                <div class="flex justify-between bg-terra-50 px-5 py-2.5 font-semibold"><dt>Stok siap jual</dt><dd>{{ Fmt::kg($flow->pool_kg) }}</dd></div>
                <div class="flex justify-between px-5 py-2.5"><dt>Sisa akhir hari</dt><dd>{{ $closed ? Fmt::kg($flow->leftover->leftover_kg) : '—' }}</dd></div>
                <div class="flex justify-between px-5 py-2.5 font-semibold"><dt>Terjual (estimasi)</dt><dd>{{ $closed ? Fmt::kg($flow->pool_kg - $flow->leftover->leftover_kg) : '—' }}</dd></div>
            </dl>
            @if ($spill)
                <p class="border-t border-gray-100 px-5 py-3 text-xs text-gray-500">Sisa gabungan {{ Fmt::kg($spill->total_kg) }} dilimpahkan ke <b>{{ $spill->targetCart->code }}</b> pada {{ $spill->target_date->format('d M Y') }}.</p>
            @endif
        </section>

        {{-- HPP kentang --}}
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <h2 class="border-b border-gray-100 px-5 py-4 font-semibold">HPP kentang (FIFO)</h2>
            <dl class="divide-y divide-gray-100 text-sm">
                <div class="flex justify-between px-5 py-2.5"><dt>Nilai keluar gudang</dt><dd>{{ Fmt::rp($flow->received_cost) }}</dd></div>
                <div class="flex justify-between px-5 py-2.5"><dt>+ Nilai limpahan masuk</dt><dd>{{ Fmt::rp($flow->carry_cost) }}</dd></div>
                <div class="flex justify-between px-5 py-2.5"><dt>− Nilai sisa</dt><dd>{{ $closed ? Fmt::rp($flow->leftover->leftover_cost) : '—' }}</dd></div>
                <div class="flex justify-between bg-terra-50 px-5 py-2.5 font-semibold"><dt>HPP kentang hari ini</dt><dd>{{ Fmt::rp($pl->potato_hpp) }}</dd></div>
            </dl>
        </section>
    </div>

    {{-- Batch FIFO per distribusi --}}
    <section class="mt-6 overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
        <h2 class="border-b border-gray-100 px-5 py-4 font-semibold">Rincian pengambilan dari gudang</h2>
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-2">Jenis</th><th>Batch kulakan</th><th>Qty</th><th>Harga/kg</th><th class="pr-5 text-right">Nilai</th></tr></thead>
            <tbody>
            @forelse ($dists as $dist)
                @foreach ($dist->allocations as $a)
                    <tr class="border-t border-gray-100">
                        <td class="px-5 py-2">{{ $dist->type === 'morning' ? 'Pagi' : 'Top-up' }} @if($dist->note)<span class="text-xs text-gray-400">· {{ $dist->note }}</span>@endif</td>
                        <td><a class="hover:underline" href="{{ route('purchases.show', $a->purchase) }}">{{ $a->purchase->purchase_date->format('d M Y') }}</a> <x-badge :status="$a->purchase->type" /></td>
                        <td>{{ Fmt::kg($a->qty_kg) }}</td>
                        <td>{{ Fmt::rp($a->unit_cost) }}</td>
                        <td class="pr-5 text-right">{{ Fmt::rp($a->qty_kg * $a->unit_cost) }}</td>
                    </tr>
                @endforeach
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Tidak ada pengambilan dari gudang pada tanggal ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4"><h2 class="font-semibold">Bahan pendukung</h2><span class="text-sm font-semibold">{{ Fmt::rp($support->sum('total_cost')) }}</span></div>
            <table class="w-full text-sm"><tbody>
            @forelse ($support as $u)
                <tr class="border-t border-gray-100 first:border-0"><td class="px-5 py-2">{{ $u->material_name }}</td><td>{{ rtrim(rtrim(number_format($u->quantity, 2, ',', '.'), '0'), ',') }} {{ $u->unit }}</td><td class="pr-5 text-right">{{ Fmt::rp($u->total_cost) }}</td></tr>
            @empty
                <tr><td class="px-5 py-6 text-center text-gray-400">Belum ada bahan pendukung.</td></tr>
            @endforelse
            </tbody></table>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4"><h2 class="font-semibold">Kas kecil lapak (POS)</h2><span class="text-sm font-semibold">{{ Fmt::rp($expenses->sum('amount')) }}</span></div>
            <table class="w-full text-sm"><tbody>
            @forelse ($expenses as $e)
                <tr class="border-t border-gray-100 first:border-0"><td class="px-5 py-2">{{ $e->description }}</td><td class="text-gray-400">{{ \Carbon\Carbon::parse($e->created_at)->setTimezone(Fmt::TZ)->format('H:i') }}</td><td class="pr-5 text-right">{{ Fmt::rp($e->amount) }}</td></tr>
            @empty
                <tr><td class="px-5 py-6 text-center text-gray-400">Tidak ada pengeluaran kas kecil.</td></tr>
            @endforelse
            </tbody></table>
        </section>
    </div>
</x-app-layout>
