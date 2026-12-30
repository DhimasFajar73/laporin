<!doctype html>
<html lang="id" data-tema="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="robots" content="noindex">
    <title>Permintaan demo - LaporIN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.tampilan')
    @vite(['resources/css/situs.css'])
</head>
<body>
<x-situs.kepala-tim />
<main class="k-halaman s-lebar">
    <x-situs.tab-tim kini="kontak" />
    <div class="k-atas">
        <div><h1>Permintaan demo</h1><p>{{ $daftar->total() }} permintaan dari perusahaan</p></div>
        <a class="s-btn gelap besar" href="{{ route('situs.tim.ekspor') }}"><x-ph name="file-xls" />Unduh Excel</a>
    </div>
    @if($daftar->isEmpty())
        <p class="k-kosong">Belum ada permintaan demo.</p>
    @endif
    <ul class="k-daftar">
        @foreach($daftar as $m)
            <li class="minta">
                <div>
                    <h3 data-asli>{{ $m->perusahaan }}</h3>
                    <small><span data-asli>{{ $m->nama }}</span>@if($m->mesin)<span>, </span><span>{{ $mesin[$m->mesin] }} mesin</span>@endif</small>
                    @if($m->pesan)<p data-asli>{{ $m->pesan }}</p>@endif
                </div>
                <div class="k-nilai">
                    <a href="mailto:{{ $m->email }}" data-asli>{{ $m->email }}</a>
                    @if($m->telepon)<a href="https://wa.me/{{ preg_replace(['/\D/', '/^0/'], ['', '62'], $m->telepon) }}" target="_blank" rel="noopener" data-asli>{{ $m->telepon }}</a>@endif
                    <time datetime="{{ $m->dikirim_pada }}">{{ \Illuminate\Support\Carbon::parse($m->dikirim_pada)->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</time>
                </div>
            </li>
        @endforeach
    </ul>
    @if($daftar->hasPages())<nav aria-label="Halaman">@if(!$daftar->onFirstPage())<a href="{{ $daftar->previousPageUrl() }}">Sebelumnya</a>@endif<span>{{ $daftar->currentPage() }} dari {{ $daftar->lastPage() }}</span>@if($daftar->hasMorePages())<a href="{{ $daftar->nextPageUrl() }}">Berikutnya</a>@endif</nav>@endif
</main>
</body>
</html>
