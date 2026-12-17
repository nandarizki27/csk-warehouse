<x-app-layout title="Kulakan Kentang" :subtitle="'Stok gudang saat ini: '.\App\Support\Fmt::kg($stockKg)">
    <x-slot name="actions"><a href="{{ route('purchases.create') }}" class="rounded-lg bg-terra-600 px-4 py-2 text-sm font-semibold text-white hover:bg-terra-700">+ Kulakan Baru</a></x-slot>

    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3">Tanggal</th><th>Jenis</th><th>Supplier</th><th>Qty</th><th>Sisa</th><th>Harga/kg</th><th>Total</th><th>Status</th></tr>
            </thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr class="border-t border-gray-100 hover:bg-terra-50/40">
                    <td class="px-5 py-3"><a class="font-semibold hover:underline" href="{{ route('purchases.show', $p) }}">{{ $p->purchase_date->format('d M Y') }}</a></td>
                    <td><x-badge :status="$p->type" /></td>
                    <td>{{ $p->supplier_name }}</td>
                    <td>{{ \App\Support\Fmt::kg($p->qty_kg) }}</td>
                    <td>{{ \App\Support\Fmt::kg($p->remaining_kg) }}</td>
                    <td>{{ \App\Support\Fmt::rp($p->price_per_kg) }}</td>
                    <td>{{ \App\Support\Fmt::rp($p->total_cost) }}</td>
                    <td><x-badge :status="$p->payment_type === 'cash' ? 'cash' : $p->payment_status" /></td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-5 py-10 text-center text-gray-400">Belum ada kulakan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $purchases->links() }}</div>
</x-app-layout>
