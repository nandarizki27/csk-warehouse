<x-app-layout :title="'Edit '.$cart->code" :subtitle="'Akun POS: '.$cart->user?->branch_name.' (tidak bisa diubah dari sini)'">
    <form method="POST" action="{{ route('carts.update', $cart) }}" class="max-w-lg space-y-4 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf @method('PUT')
        <div>
            <x-input-label for="name" value="Nama gerobak" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $cart->name)" required />
        </div>
        <div>
            <x-input-label for="daily_quota_kg" value="Kuota harian (kg)" />
            <x-text-input id="daily_quota_kg" name="daily_quota_kg" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('daily_quota_kg', $cart->daily_quota_kg)" required />
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $cart->is_active)) class="rounded border-gray-300 text-terra-600 focus:ring-terra-500"> Gerobak aktif
        </label>
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('carts.index') }}" class="py-2 text-sm text-gray-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
