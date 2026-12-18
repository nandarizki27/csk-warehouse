<x-app-layout title="Kulakan Baru" subtitle="Setiap kulakan menjadi 1 batch stok FIFO">
    <form method="POST" action="{{ route('purchases.store') }}"
          x-data="{ type: '{{ old('type', 'weekly') }}', pay: '{{ old('payment_type', 'credit') }}', qty: {{ (float) old('qty_kg', 700) }}, price: {{ (int) \App\Support\Fmt::digits(old('price_per_kg', 0)) }},
                    get total() { return Math.round(this.qty * this.price) } }"
          class="max-w-2xl space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="purchase_date" value="Tanggal kulakan" />
                <x-text-input id="purchase_date" name="purchase_date" type="date" class="mt-1 block w-full" :value="old('purchase_date', \App\Support\Fmt::today())" required />
            </div>
            <div>
                <x-input-label for="type" value="Jenis kulakan" />
                <select id="type" name="type" x-model="type" @change="if (type === 'weekly') { qty = 700; pay = 'credit' }" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                    <option value="weekly">Utama (mingguan)</option>
                    <option value="retail">Eceran / tambahan</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="supplier_name" value="Supplier" />
                <x-text-input id="supplier_name" name="supplier_name" class="mt-1 block w-full" :value="old('supplier_name', 'Supplier Utama')" required />
            </div>
            <div>
                <x-input-label for="qty_kg" value="Jumlah (kg)" />
                <x-text-input id="qty_kg" name="qty_kg" type="number" step="0.01" min="0.01" x-model.number="qty" class="mt-1 block w-full" required />
            </div>
            <div>
                <x-input-label for="price_per_kg" value="Harga per kg (Rp)" />
                <x-text-input id="price_per_kg" name="price_per_kg" type="text" x-rupiah @rupiah-input="price = $event.detail.raw" :value="\App\Support\Fmt::digits(old('price_per_kg'))" placeholder="12.500" class="mt-1 block w-full" required />
            </div>
            <div>
                <x-input-label for="payment_type" value="Pembayaran" />
                <select id="payment_type" name="payment_type" x-model="pay" class="mt-1 block w-full rounded-lg border-gray-300 focus:border-terra-500 focus:ring-terra-500">
                    <option value="credit">Hutang (tempo)</option>
                    <option value="cash">Tunai</option>
                </select>
            </div>
            <div class="flex items-end">
                <div class="w-full rounded-lg bg-terra-50 px-4 py-2 text-sm">Total: <span class="font-bold text-terra-800" x-text="'Rp' + total.toLocaleString('id-ID')"></span></div>
            </div>
            <div class="sm:col-span-2">
                <x-input-label for="note" value="Catatan (opsional)" />
                <x-text-input id="note" name="note" class="mt-1 block w-full" :value="old('note')" />
            </div>
        </div>
        <div class="flex gap-3">
            <x-primary-button>Simpan Kulakan</x-primary-button>
            <a href="{{ route('purchases.index') }}" class="py-2 text-sm text-gray-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
