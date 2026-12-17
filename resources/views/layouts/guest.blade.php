<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Masuk · Gudang CSK</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900">
        <div class="flex min-h-screen flex-col items-center justify-center bg-terra-50 px-4">
            <div class="mb-6 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-terra-600 text-lg font-bold text-white">CSK</div>
                <h1 class="mt-3 text-xl font-bold">Gudang CSK</h1>
                <p class="text-sm text-gray-500">Khusus Owner · Cimol Stick Kentang</p>
            </div>
            <div class="w-full max-w-md rounded-2xl border border-terra-100 bg-white px-6 py-6 shadow-sm">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
