<x-app-layout title="Hutang Supplier" :subtitle="'Total sisa hutang: '.\App\Support\Fmt::rp($totalDebt)">
    <div class="overflow-x-auto rounded-2xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3">Tanggal</th><th>Supplier</th><th>Tagihan</th><th>Terbayar</th><th>Sisa</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr class="border-t border-gray-100">
                    <td class="px-5 py-3">{{ $p->purchase_date->format('d M Y') }}</td>
                    <td>{{ $p->supplier_name }} <span class="text-xs text-gray-400">· {{ \App\Support\Fmt::kg($p->qty_kg) }}</span></td>
                    <td>{{ \App\Support\Fmt::rp($p->total_cost) }}</td>
                    <td>{{ \App\Support\Fmt::rp($p->paid_amount) }}</td>
                    <td class="font-semibold">{{ \App\Support\Fmt::rp($p->outstanding) }}</td>
                    <td><x-badge :status="$p->payment_status" /></td>
                    <td class="pr-5 text-right"><a href="{{ route('purchases.show', $p) }}" class="font-semibold text-terra-700 hover:underline">{{ $p->outstanding > 0 ? 'Bayar' : 'Detail' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="px-5 py-10 text-center text-gray-400">Belum ada hutang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
