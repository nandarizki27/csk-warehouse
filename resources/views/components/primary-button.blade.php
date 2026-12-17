<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-4 py-2 bg-terra-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-terra-700 focus:bg-terra-700 active:bg-terra-800 focus:outline-none focus:ring-2 focus:ring-terra-500 focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
