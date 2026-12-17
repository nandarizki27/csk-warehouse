<x-app-layout title="Dashboard" subtitle="Ringkasan gudang kentang & hutang supplier">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Stok Gudang" :value="\App\Support\Fmt::kg($stockKg)" :hint="$batches->count().' batch aktif'" />
        <x-stat label="Nilai Stok (FIFO)" :value="\App\Support\Fmt::rp($stockValue)" hint="Sisa kg × harga batch" />
        <x-stat label="Sisa Hutang Supplier" :value="\App\Support\Fmt::rp($debt)" hint="Kulakan tempo belum lunas" />
        <x-stat label="Kuota Harian" :value="\App\Support\Fmt::kg($quotaTotal)" hint="Total gerobak aktif" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold">Batch stok (urutan FIFO)</h2>
                <a href="{{ route('purchases.create') }}" class="text-sm font-semibold text-terra-700 hover:underline">+ Kulakan</a>
            </div>
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-2">Tanggal</th><th>Sisa</th><th>Harga/kg</th><th class="pr-5 text-right">Nilai</th></tr></thead>
                <tbody>
                @forelse ($batches as $b)
                    <tr class="border-t border-gray-100">
                        <td class="px-5 py-2"><a class="hover:underline" href="{{ route('purchases.show', $b) }}">{{ $b->purchase_date->format('d M Y') }}</a> <x-badge :status="$b->type" /></td>
                        <td>{{ \App\Support\Fmt::kg($b->remaining_kg) }}</td>
                        <td>{{ \App\Support\Fmt::rp($b->price_per_kg) }}</td>
                        <td class="pr-5 text-right">{{ \App\Support\Fmt::rp($b->remaining_kg * $b->price_per_kg) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-5 py-8 text-center text-gray-400">Gudang kosong. Catat kulakan pertama.</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold">Gerobak</h2>
                <a href="{{ route('carts.index') }}" class="text-sm font-semibold text-terra-700 hover:underline">Kelola</a>
            </div>
            <ul class="divide-y divide-gray-100 text-sm">
                @foreach ($carts as $c)
                    <li class="flex items-center justify-between px-5 py-3">
                        <div><span class="font-semibold">{{ $c->code }}</span> <span class="text-gray-500">{{ $c->user?->branch_name }}</span></div>
                        <div class="flex items-center gap-3">{{ \App\Support\Fmt::kg($c->daily_quota_kg) }}/hari <x-badge :status="$c->is_active ? 'active' : 'inactive'" /></div>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
