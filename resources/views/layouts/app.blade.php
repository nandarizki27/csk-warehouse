<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? $title.' · ' : '' }}Gudang CSK</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-gray-50 text-gray-900">
        <div x-data="{ open: false }" class="flex h-screen overflow-hidden">
            {{-- Sidebar desktop --}}
            <div class="hidden lg:flex">@include('layouts.navigation')</div>
            {{-- Sidebar mobile --}}
            <div x-show="open" x-cloak class="fixed inset-0 z-40 flex lg:hidden">
                <div class="relative flex">@include('layouts.navigation')</div>
                <div class="flex-1 bg-black/40" @click="open = false"></div>
            </div>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="flex items-center gap-3 border-b border-gray-200 bg-white px-4 py-4 sm:px-8">
                    <button class="lg:hidden rounded-md p-1 text-gray-600" @click="open = true" aria-label="Menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0 flex-1">
                        <h1 class="truncate text-lg font-bold text-gray-900">{{ $title ?? '' }}</h1>
                        @isset($subtitle)<p class="truncate text-sm text-gray-500">{{ $subtitle }}</p>@endisset
                    </div>
                    @isset($actions){{ $actions }}@endisset
                </header>

                <main class="flex-1 overflow-y-auto p-4 sm:p-8">
                    @if (session('status'))
                        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
