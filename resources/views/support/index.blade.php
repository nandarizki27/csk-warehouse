@php use App\Support\Fmt; @endphp
<x-app-layout title="Bahan Pendukung" :subtitle="'Modal non-kentang · total hari ini '.Fmt::rp($total)">
    <x-slot name="actions">
        <form method="GET"><input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-terra-500 focus:ring-terra-500"></form>
    </x-slot>

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('support.store') }}" class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="usage_date" value="{{ $date }}">
            <h2 class="font-semibold">Catat bahan</h2>
            <div>
                <x-input-label for="cart_id" value="Gerobak" />
                <select id="cart_id" name="cart_id" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                    @foreach ($carts as $c)<option value="{{ $c->id }}" @selected(old('cart_id') == $c->id)>{{ $c->code }} · {{ $c->user?->branch_name }}</option>@endforeach
                </select>
            </div>
            <div><x-input-label for="material_name" value="Nama bahan" /><x-text-input id="material_name" name="material_name" list="materials" class="mt-1 block w-full" :value="old('material_name')" placeholder="cimol mentah, sosis, balado…" required />
                <datalist id="materials">@foreach (['Cimol mentah','Otak-otak','Tahu','Sosis','Bumbu balado','Bumbu keju','Bumbu jagung','Mayzena','Royco'] as $m)<option value="{{ $m }}">@endforeach</datalist></div>
            <div class="grid grid-cols-2 gap-3">
                <div><x-input-label for="quantity" value="Jumlah" /><x-text-input id="quantity" name="quantity" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('quantity')" required /></div>
                <div><x-input-label for="unit" value="Satuan" />
                    <select id="unit" name="unit" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                        @foreach ($units as $u)<option @selected(old('unit') === $u)>{{ $u }}</option>@endforeach
                    </select></div>
            </div>
            <div><x-input-label for="total_cost" value="Biaya modal (Rp)" /><x-text-input id="total_cost" name="total_cost" type="text" x-data x-rupiah :value="\App\Support\Fmt::digits(old('total_cost'))" placeholder="45.000" class="mt-1 block w-full" required /></div>
            <x-primary-button>Simpan</x-primary-button>
        </form>

        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex flex-wrap gap-2 border-b border-gray-100 px-5 py-4 text-sm">
                @foreach ($carts as $c)<span class="rounded-full bg-terra-50 px-3 py-1"><b>{{ $c->code }}</b> {{ Fmt::rp($byCart[$c->id] ?? 0) }}</span>@endforeach
            </div>
            <table class="w-full text-sm">
                <tbody>
                @forelse ($usages as $u)
                    <tr class="border-t border-gray-100 first:border-0">
                        <td class="px-5 py-2 font-bold">{{ $u->cart->code }}</td>
                        <td>{{ $u->material_name }}</td>
                        <td>{{ rtrim(rtrim(number_format($u->quantity, 2, ',', '.'), '0'), ',') }} {{ $u->unit }}</td>
                        <td>{{ Fmt::rp($u->total_cost) }}</td>
                        <td class="pr-5 text-right">
                            <form method="POST" action="{{ route('support.destroy', $u) }}" onsubmit="return confirm('Hapus catatan ini?')">@csrf @method('DELETE')<button class="text-xs font-semibold text-red-600 hover:underline">Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="px-5 py-10 text-center text-gray-400">Belum ada bahan pendukung pada tanggal ini.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-app-layout>
