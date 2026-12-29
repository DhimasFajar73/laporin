<!doctype html>
<html lang="id" data-tema="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="robots" content="noindex">
    <title>Masukan pengunjung - LaporIN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.tampilan')
    @vite(['resources/css/situs.css'])
</head>
<body>
@include('components.situs.warna')
<main class="k-masuk">
    <form method="POST" action="{{ route('situs.tim.masuk') }}">
        @csrf
        <a href="/" class="s-logo"><x-situs.logo /></a>
        <div>
            <h1>Khusus tim LaporIN</h1>
            <p>Isi password tim untuk membaca permintaan demo dan masukan.</p>
        </div>
        <div class="m-isian">
            <label for="sandi">Password tim</label>
            <input id="sandi" name="sandi" type="password" required autofocus autocomplete="current-password" @error('sandi') aria-invalid="true" aria-describedby="galat" @enderror>
            @error('sandi')<p class="m-salah" id="galat" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="s-btn gelap besar">Masuk</button>
    </form>
</main>
</body>
</html>
