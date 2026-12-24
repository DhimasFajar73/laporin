<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'LaporIN | Informasi Mesin')</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0f172a">

    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>

<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">

    {{-- Halaman QR mandiri tanpa sidebar dan topbar Dashboard --}}
    <main class="min-h-screen flex items-center justify-center px-4 py-6 sm:px-6 sm:py-10">

        <div class="w-full max-w-4xl">

            {{-- Brand sederhana, bukan navigasi Dashboard --}}
            <div class="flex justify-center mb-6">
                <img
                    src="{{ asset('images/Long.svg') }}"
                    alt="LaporIN"
                    class="h-8 sm:h-9 w-auto max-w-full object-contain brightness-0"
                >
            </div>

            @yield('content')

        </div>

    </main>

    {{-- Ikon --}}
    <script src="https://unpkg.com/lucide@latest"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        });
    </script>

    {{-- Script khusus halaman, termasuk scanner QR --}}
    @stack('scripts')

</body>
</html>
