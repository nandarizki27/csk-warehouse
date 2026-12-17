@props(['status'])
@php
    $map = [
        'paid' => ['Lunas', 'bg-green-100 text-green-800'],
        'partial' => ['Cicil', 'bg-amber-100 text-amber-800'],
        'unpaid' => ['Belum Lunas', 'bg-red-100 text-red-800'],
        'weekly' => ['Mingguan', 'bg-terra-100 text-terra-800'],
        'retail' => ['Eceran', 'bg-sky-100 text-sky-800'],
        'cash' => ['Tunai', 'bg-gray-100 text-gray-700'],
        'credit' => ['Hutang', 'bg-orange-100 text-orange-800'],
        'active' => ['Aktif', 'bg-green-100 text-green-800'],
        'inactive' => ['Nonaktif', 'bg-gray-100 text-gray-600'],
    ];
    [$label, $cls] = $map[$status] ?? [$status, 'bg-gray-100 text-gray-700'];
@endphp
<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $cls }}">{{ $label }}</span>
