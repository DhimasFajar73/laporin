<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    {{-- interactive-widget: keyboard HP mengecilkan halaman. Tanpa ini Chrome Android menyisakan ruang kosong di atas keyboard. --}}
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.tampilan')
    <title>@yield('title', 'Login - LaporIN')</title>
    <meta name="description" content="Halaman masuk LaporIN, aplikasi laporan kerusakan mesin untuk karyawan pabrik.">

    {{-- ============================================ --}}
    {{-- FAVICON                                       --}}
    {{-- ============================================ --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    {{-- ============================================ --}}
    {{-- FONT INTER                                    --}}
    {{-- ============================================ --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-900">
    @yield('content')
</body>
</html>