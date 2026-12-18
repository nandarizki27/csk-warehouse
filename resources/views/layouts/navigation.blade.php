@php
    $items = [
        ['dashboard', 'Dashboard', 'dashboard', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
        ['carts.index', 'Gerobak', 'carts.*', 'M3 6h18l-2 9H6L3 6zm4 14a1 1 0 100-2 1 1 0 000 2zm10 0a1 1 0 100-2 1 1 0 000 2z'],
        ['purchases.index', 'Kulakan Kentang', 'purchases.*', 'M20 7l-8-4-8 4v10l8 4 8-4V7zM4 7l8 4m0 0l8-4m-8 4v10'],
        ['distributions.index', 'Distribusi Harian', 'distributions.*', 'M8 7h12M8 12h12M8 17h12M4 7h.01M4 12h.01M4 17h.01'],
        ['support.index', 'Bahan Pendukung', 'support.*', 'M9 3h6v4l3 12a1 1 0 01-1 1H7a1 1 0 01-1-1L9 7V3z'],
        ['debts.index', 'Hutang Supplier', 'debts.*', 'M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
    ];
    $soon = ['Closing & Sisa', 'Laporan Laba Rugi'];
@endphp
<aside class="flex h-full w-64 shrink-0 flex-col border-r border-terra-100 bg-terra-50">
    <div class="flex items-center gap-3 px-5 py-5">
        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-terra-600 text-white font-bold">CSK</div>
        <div>
            <div class="text-sm font-bold text-gray-900 leading-tight">Gudang CSK</div>
            <div class="text-xs text-gray-500">Cimol Stick Kentang</div>
        </div>
    </div>

    <nav class="flex-1 space-y-1 overflow-y-auto px-3">
        @foreach ($items as [$route, $label, $pattern, $icon])
            <a href="{{ route($route) }}"
               class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition {{ request()->routeIs($pattern) ? 'bg-terra-600 text-white shadow-sm' : 'text-gray-700 hover:bg-terra-100' }}">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                {{ $label }}
            </a>
        @endforeach

        <div class="px-3 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Segera hadir</div>
        @foreach ($soon as $label)
            <div class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-gray-400 cursor-not-allowed">
                <span class="h-5 w-5 rounded border border-dashed border-gray-300"></span>{{ $label }}
            </div>
        @endforeach
    </nav>

    <div class="border-t border-terra-100 p-4">
        <div class="truncate text-sm font-semibold text-gray-800">{{ Auth::user()->name }}</div>
        <div class="truncate text-xs text-gray-500">Owner</div>
        <form method="POST" action="{{ route('logout') }}" class="mt-2">
            @csrf
            <button class="text-xs font-medium text-terra-700 hover:underline">Keluar</button>
        </form>
    </div>
</aside>
