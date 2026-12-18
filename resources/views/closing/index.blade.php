@php use App\Support\Fmt; @endphp
<x-app-layout title="Closing & Sisa Harian" :subtitle="$closed ? 'Sudah di-closing · bisa diubah selama tanggal tujuan belum di-closing' : 'Input sisa kentang mentah per gerobak (kg)'">
    <x-slot name="actions">
        <form method="GET"><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-terra-500 focus:ring-terra-500"></form>
    </x-slot>

    @if ($consolidation)
        <div class="mb-4 rounded-xl border border-terra-200 bg-terra-50 px-4 py-3 text-sm">
            Limpahan: <b>{{ Fmt::kg($consolidation->total_kg) }}</b> (nilai {{ Fmt::rp($consolidation->total_cost) }}) →
            <b>{{ $consolidation->targetCart->code }}</b> pada {{ $consolidation->target_date->translatedFormat('d F Y') }}.
        </div>
    @endif

    <form method="POST" action="{{ route('closing.store') }}"
          x-data="{ left: { @foreach ($rows as $r) {{ $r->cart->id }}: {{ (float) ($r->leftover?->leftover_kg ?? old('left.'.$r->cart->id, 0)) }}, @endforeach }, get total() { return Object.values(this.left).reduce((a, b) => a + (parseFloat(b) || 0), 0) } }">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">

        <section class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                    <tr><th class="px-5 py-3">Gerobak</th><th>Dari gudang</th><th>Limpahan kemarin</th><th>Siap jual</th><th>Sisa (kg)</th><th>Terjual</th><th>Nilai sisa</th></tr>
                </thead>
                <tbody>
                @foreach ($rows as $r)
                    <tr class="border-t border-gray-100">
                        <td class="px-5 py-3 font-bold">{{ $r->cart->code }}</td>
                        <td>{{ Fmt::kg($r->received_kg) }}</td>
                        <td>{{ $r->carry_kg > 0 ? Fmt::kg($r->carry_kg) : '—' }}</td>
                        <td class="font-semibold">{{ Fmt::kg($r->pool_kg) }}</td>
                        <td><x-text-input name="left[{{ $r->cart->id }}]" type="number" step="0.01" min="0" :max="$r->pool_kg" x-model.number="left[{{ $r->cart->id }}]" class="w-24" /></td>
                        <td x-text="({{ $r->pool_kg }} - (parseFloat(left[{{ $r->cart->id }}]) || 0)).toFixed(2).replace(/\.?0+$/, '') + ' kg'"></td>
                        <td>{{ $r->leftover ? Fmt::rp($r->leftover->leftover_cost) : '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="mt-6 grid max-w-3xl gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-3">
            <div class="sm:col-span-3 text-sm">Sisa gabungan 4 gerobak: <span class="text-lg font-bold text-terra-800" x-text="total.toFixed(2).replace(/\.?0+$/, '') + ' kg'"></span>
                <span class="text-gray-500">— ditambahkan ke jatah tetap gerobak tujuan (kuota tidak dikurangi).</span></div>
            <div>
                <x-input-label for="target_cart_id" value="Gerobak tujuan limpahan" />
                <select id="target_cart_id" name="target_cart_id" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                    @foreach ($carts as $c)<option value="{{ $c->id }}" @selected(old('target_cart_id', $consolidation?->target_cart_id) == $c->id)>{{ $c->code }} · {{ $c->user?->branch_name }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="target_date" value="Dipakai pada tanggal" />
                <x-text-input id="target_date" name="target_date" type="date" class="mt-1 block w-full" :value="old('target_date', $consolidation?->target_date?->toDateString() ?? $nextDate)" />
            </div>
            <div class="flex items-end"><x-primary-button>{{ $closed ? 'Perbarui Closing' : 'Simpan Closing' }}</x-primary-button></div>
        </section>
    </form>
</x-app-layout>
