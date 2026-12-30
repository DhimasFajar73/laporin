{{-- Halaman error yang berdiri sendiri: tanpa sesi, database, maupun berkas build. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('judul') - LaporIN</title>
    @include('partials.tampilan', ['bahasa' => false])
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <x-error.gaya />
</head>
<body class="er-luar" data-lampu="@yield('lampu')">
    <x-error.latar />
    <a class="er-logo" href="{{ url('/') }}"><img class="terang" src="{{ asset('images/Long-gelap.svg') }}" alt="LaporIN, ke halaman depan"><img class="gelap" src="{{ asset('images/Long.svg') }}" alt="LaporIN, ke halaman depan"></a>
    @yield('content')
    <small>&copy; {{ date('Y') }} LaporIN. Sistem pelaporan kerusakan mesin</small>
</body>
</html>
