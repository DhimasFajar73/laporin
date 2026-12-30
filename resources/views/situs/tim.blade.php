@php
    $wajah = [1 => ['smiley-angry', 'Tidak puas'], 2 => ['smiley-sad', 'Kurang puas'], 3 => ['smiley-meh', 'Biasa saja'], 4 => ['smiley', 'Puas'], 5 => ['smiley-wink', 'Sangat puas']];
    $minat = ['ya' => 'Mau pakai', 'mungkin' => 'Mungkin pakai', 'tidak' => 'Belum mau pakai'];
    $saringan = ['lihat' => 'masukan'] + array_filter(request()->only('cari', 'jenis', 'peran', 'puas'));
@endphp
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
<x-situs.kepala-tim />
<main class="k-halaman s-lebar">
    <x-situs.tab-tim kini="masukan" />
    <div class="k-atas">
        <div><h1>Masukan pengunjung</h1><p>{{ count($semua) }} masukan dari pengunjung demo</p></div>
        <a class="s-btn gelap besar" href="{{ route('situs.tim.ekspor', $saringan) }}"><x-ph name="file-xls" />Unduh Excel</a>
    </div>
    <div class="k-ringkas">
        @foreach($kategori as $k => [$nama])<div><b>{{ $semua->where('kategori', $k)->count() }}</b>{{ $nama }}</div>@endforeach
        <div><b id="rata">{{ $semua->count() ? number_format($semua->avg('puas'), 1, ',', '.') : '0' }}</b>Rata-rata kepuasan</div>
    </div>
    <form class="k-saring" method="GET"><input type="hidden" name="lihat" value="masukan">
        <div class="m-isian"><label for="cari">Cari</label><input id="cari" name="cari" type="search" value="{{ request('cari') }}" placeholder="Isi, nama, atau email"></div>
        <div class="m-isian"><label for="jenis">Jenis</label><select id="jenis" name="jenis"><option value="">Semua jenis</option>@foreach($kategori as $k => [$nama])<option value="{{ $k }}" @selected(request('jenis') === $k)>{{ $nama }}</option>@endforeach</select></div>
        <div class="m-isian"><label for="peran">Role</label><select id="peran" name="peran"><option value="">Semua role</option>@foreach($peran as $k => $satu)<option value="{{ $k }}" @selected(request('peran') === $k)>{{ $satu['nama'] }}</option>@endforeach</select></div>
        <div class="m-isian"><label for="puas">Kepuasan</label><select id="puas" name="puas"><option value="">Semua nilai</option><option value="tinggi" @selected(request('puas') === 'tinggi')>Puas (4 sampai 5)</option><option value="rendah" @selected(request('puas') === 'rendah')>Belum puas (1 sampai 3)</option></select></div>
        <button type="submit" class="s-btn gelap">Terapkan</button>
    </form>
    @if($daftar->isEmpty())
        @if($semua->isEmpty())<p class="k-kosong">Belum ada masukan.</p>@else<p class="k-kosong">Tidak ada masukan yang cocok. <a href="{{ route('situs.tim', ['lihat' => 'masukan']) }}"><u>Hapus filter</u></a></p>@endif
    @else
        <ul class="k-daftar">
            @foreach($daftar as $m)
                <li>
                    <span class="jenis k-{{ $m->kategori }}" title="{{ $kategori[$m->kategori][0] }}"><x-ph :name="$kategori[$m->kategori][1]" weight="duotone" /></span>
                    <div>
                        <p data-asli>{{ $m->pesan }}</p>
                        <small><span>{{ $kategori[$m->kategori][0] }}</span>, <span>{{ $m->peran ? $peran[$m->peran]['nama'] : 'Umum' }}</span>{!! $m->nama ? ', <span data-asli>'.e($m->nama).'</span>' : '' !!}{!! $m->email ? ', <a href="mailto:'.e($m->email).'" data-asli>'.e($m->email).'</a>' : '' !!}</small>
                    </div>
                    <div class="k-nilai">
                        <span><x-ph :name="$wajah[$m->puas][0]" weight="duotone" /><b>{{ $wajah[$m->puas][1] }}</b></span>
                        <span>{{ $minat[$m->minat] }}</span>
                        <time datetime="{{ $m->dikirim_pada }}">{{ \Illuminate\Support\Carbon::parse($m->dikirim_pada)->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</time>
                    </div>
                </li>
            @endforeach
        </ul>
        @if($akhir > 1)<nav aria-label="Halaman">@if($hal > 1)<a href="{{ route('situs.tim', $saringan + ['hal' => $hal - 1]) }}">Sebelumnya</a>@endif<span>{{ $hal }} dari {{ $akhir }}</span>@if($hal < $akhir)<a href="{{ route('situs.tim', $saringan + ['hal' => $hal + 1]) }}">Berikutnya</a>@endif</nav>@endif
    @endif
</main>
<script>if (localStorage.getItem('laporin:bahasa') === 'en') { const r = document.getElementById('rata'); r.textContent = r.textContent.replace(',', '.'); }</script>
</body>
</html>
