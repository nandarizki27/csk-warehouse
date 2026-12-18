<x-app-layout title="Gerobak" subtitle="4 gerobak terhubung ke akun cabang di POS (read-only)">
    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3">Kode</th><th>Nama</th><th>Akun POS</th><th>Kuota/hari</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($carts as $c)
                <tr class="border-t border-gray-100">
                    <td class="px-5 py-3 font-bold">{{ $c->code }}</td>
                    <td>{{ $c->name }}</td>
                    <td class="text-gray-600">{{ $c->user?->branch_name ?? '—' }} <span class="text-xs text-gray-400">(user #{{ $c->user_id }})</span></td>
                    <td>{{ \App\Support\Fmt::kg($c->daily_quota_kg) }}</td>
                    <td><x-badge :status="$c->is_active ? 'active' : 'inactive'" /></td>
                    <td class="pr-5 text-right"><a href="{{ route('carts.daily', $c) }}" class="font-semibold text-terra-700 hover:underline">Rincian</a> <span class="text-gray-300">·</span> <a href="{{ route('carts.edit', $c) }}" class="font-semibold text-terra-700 hover:underline">Edit</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
