@php use App\Support\Fmt; @endphp
<x-app-layout title="Distribusi Harian" :subtitle="'Stok gudang: '.Fmt::kg($stockKg)">
    <x-slot name="actions">
        <form method="GET" class="flex items-center gap-2">
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="rounded-lg border-gray-300 text-sm focus:border-terra-500 focus:ring-terra-500">
        </form>
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat label="Kentang Keluar" :value="Fmt::kg($rows->sum('kg'))" hint="Pagi + top-up" />
        <x-stat label="HPP Kentang (FIFO)" :value="Fmt::rp($rows->sum('cost'))" />
        <x-stat label="Bahan Pendukung" :value="Fmt::rp($rows->sum('support'))" hint="Modal non-kentang hari ini" />
    </div>

    <section class="mt-6 overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3">Gerobak</th><th>Kuota</th><th>Pagi</th><th>Top-up</th><th>Total kg</th><th>HPP kentang</th><th>Bahan</th></tr>
            </thead>
            <tbody>
            @foreach ($rows as $r)
                <tr class="border-t border-gray-100">
                    <td class="px-5 py-3 font-bold"><a class="hover:underline" href="{{ route('carts.daily', [$r->cart, 'date' => $date]) }}">{{ $r->cart->code }}</a> @unless($r->cart->is_active)<x-badge status="inactive" />@endunless</td>
                    <td>{{ Fmt::kg($r->cart->daily_quota_kg) }}</td>
                    <td>{{ $r->hasMorning ? Fmt::kg($r->morning) : '—' }}</td>
                    <td>{{ $r->topup > 0 ? Fmt::kg($r->topup) : '—' }}</td>
                    <td class="font-semibold">{{ Fmt::kg($r->kg) }}</td>
                    <td>{{ Fmt::rp($r->cost) }}</td>
                    <td>{{ Fmt::rp($r->support) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <form method="POST" action="{{ route('distributions.morning') }}" class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <h2 class="font-semibold">Distribusi pagi (sesuai kuota)</h2>
            @foreach ($rows->where('cart.is_active', true) as $r)
                <div class="flex items-center gap-3">
                    <label class="w-32 text-sm font-medium" for="qty-{{ $r->cart->id }}">{{ $r->cart->code }} · {{ $r->cart->user?->branch_name }}</label>
                    @if ($r->hasMorning)
                        <span class="text-sm text-gray-500">Sudah menerima {{ Fmt::kg($r->morning) }}</span>
                    @else
                        <x-text-input id="qty-{{ $r->cart->id }}" name="qty[{{ $r->cart->id }}]" type="number" step="0.01" min="0" class="w-28" :value="old('qty.'.$r->cart->id, $r->cart->daily_quota_kg + 0)" />
                        <span class="text-sm text-gray-500">kg</span>
                    @endif
                </div>
            @endforeach
            <x-primary-button>Distribusikan</x-primary-button>
        </form>

        <form method="POST" action="{{ route('distributions.topup') }}" class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <input type="hidden" name="date" value="{{ $date }}">
            <h2 class="font-semibold">Top-up darurat tengah hari</h2>
            <div>
                <x-input-label for="cart_id" value="Gerobak" />
                <select id="cart_id" name="cart_id" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                    @foreach ($carts as $c)<option value="{{ $c->id }}" @selected(old('cart_id') == $c->id)>{{ $c->code }} · {{ $c->user?->branch_name }}</option>@endforeach
                </select>
            </div>
            <div><x-input-label for="qty_kg" value="Tambahan (kg)" /><x-text-input id="qty_kg" name="qty_kg" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('qty_kg')" required /></div>
            <div><x-input-label for="note" value="Catatan" /><x-text-input id="note" name="note" class="mt-1 block w-full" :value="old('note')" /></div>
            <x-primary-button>Ambil dari Gudang</x-primary-button>
        </form>
    </div>

    <section class="mt-6 rounded-2xl border border-gray-200 bg-white shadow-sm">
        <h2 class="border-b border-gray-100 px-5 py-4 font-semibold">Riwayat distribusi {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}</h2>
        <table class="w-full text-sm">
            <tbody>
            @forelse ($dists as $d)
                <tr class="border-t border-gray-100 first:border-0">
                    <td class="px-5 py-2 font-bold">{{ $d->cart->code }}</td>
                    <td>{{ $d->type === 'morning' ? 'Pagi' : 'Top-up' }}</td>
                    <td>{{ Fmt::kg($d->qty_kg) }}</td>
                    <td>{{ Fmt::rp($d->total_cost) }}</td>
                    <td class="text-gray-500">{{ $d->note }}</td>
                    <td class="pr-5 text-right">
                        <form method="POST" action="{{ route('distributions.destroy', $d) }}" onsubmit="return confirm('Batalkan distribusi ini? Stok kembali ke gudang.')">
                            @csrf @method('DELETE')
                            <button class="text-xs font-semibold text-red-600 hover:underline">Batalkan</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td class="px-5 py-8 text-center text-gray-400">Belum ada distribusi pada tanggal ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</x-app-layout>
