<x-app-layout :title="'Kulakan '.$purchase->purchase_date->format('d M Y')" :subtitle="$purchase->supplier_name">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Qty / Sisa" :value="\App\Support\Fmt::kg($purchase->qty_kg)" :hint="'Sisa '.\App\Support\Fmt::kg($purchase->remaining_kg)" />
        <x-stat label="Harga / kg" :value="\App\Support\Fmt::rp($purchase->price_per_kg)" />
        <x-stat label="Total Tagihan" :value="\App\Support\Fmt::rp($purchase->total_cost)" :hint="'Terbayar '.\App\Support\Fmt::rp($purchase->paid_amount)" />
        <x-stat label="Sisa Hutang" :value="\App\Support\Fmt::rp($purchase->outstanding)" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="rounded-2xl border border-gray-200 bg-white shadow-sm lg:col-span-2">
            <div class="flex items-center gap-2 border-b border-gray-100 px-5 py-4">
                <h2 class="font-semibold">Riwayat pembayaran</h2>
                <x-badge :status="$purchase->type" />
                <x-badge :status="$purchase->payment_type === 'cash' ? 'cash' : $purchase->payment_status" />
            </div>
            <table class="w-full text-sm">
                <thead class="text-left text-xs uppercase text-gray-500"><tr><th class="px-5 py-2">Tanggal</th><th>Nominal</th><th>Catatan</th></tr></thead>
                <tbody>
                @forelse ($purchase->payments as $pay)
                    <tr class="border-t border-gray-100"><td class="px-5 py-2">{{ $pay->paid_date->format('d M Y') }}</td><td>{{ \App\Support\Fmt::rp($pay->amount) }}</td><td class="text-gray-500">{{ $pay->note }}</td></tr>
                @empty
                    <tr><td colspan="3" class="px-5 py-8 text-center text-gray-400">Belum ada pembayaran.</td></tr>
                @endforelse
                </tbody>
            </table>
            @if ($purchase->note)<p class="border-t border-gray-100 px-5 py-3 text-sm text-gray-500">Catatan: {{ $purchase->note }}</p>@endif
        </section>

        @if ($purchase->outstanding > 0)
        <form method="POST" action="{{ route('purchases.payments.store', $purchase) }}" class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            @csrf
            <h2 class="font-semibold">Bayar / cicil hutang</h2>
            <div><x-input-label for="paid_date" value="Tanggal bayar" /><x-text-input id="paid_date" name="paid_date" type="date" class="mt-1 block w-full" :value="old('paid_date', \App\Support\Fmt::today())" required /></div>
            <div><x-input-label for="amount" value="Nominal (Rp)" /><x-text-input id="amount" name="amount" type="text" x-data x-rupiah :value="\App\Support\Fmt::digits(old('amount'))" :placeholder="'maks. '.number_format($purchase->outstanding, 0, ',', '.')" class="mt-1 block w-full" required /></div>
            <div><x-input-label for="note" value="Catatan" /><x-text-input id="note" name="note" class="mt-1 block w-full" :value="old('note')" /></div>
            <x-primary-button>Catat Pembayaran</x-primary-button>
        </form>
        @endif
    </div>
</x-app-layout>
