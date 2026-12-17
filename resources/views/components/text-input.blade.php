@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 focus:border-terra-500 focus:ring-terra-500 rounded-lg shadow-sm']) }}>
