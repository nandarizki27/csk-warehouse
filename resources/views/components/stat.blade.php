@props(['label', 'value', 'hint' => null])
<div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
    <div class="text-xs font-semibold uppercase tracking-wide text-gray-500">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-gray-900">{{ $value }}</div>
    @if ($hint)<div class="mt-1 text-xs text-gray-500">{{ $hint }}</div>@endif
</div>
