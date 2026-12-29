@php
    $masuk = auth()->check() ? route('dashboard') : route('login');
    $kataMasuk = auth()->check() ? 'Buka Dashboard' : 'Masuk';
    $menu = ['manfaat' => 'Manfaat', 'alur' => 'Cara kerja', 'fitur' => 'Fitur', 'keamanan' => 'Keamanan'] + ($demo ? ['demo' => 'Demo'] : []);
    // [ilustrasi, judul, isi]
    $manfaat = [
        ['lapor', 'Laporan tidak tercecer', 'Foto, waktu, mesin, dan nama pelapor tersimpan sejak operator menekan kirim.'],
        ['tangani', 'Jelas siapa yang menangani', 'Nama teknisi tercatat sejak laporan diambil, jadi tidak ada mesin yang ditangani dua kali.'],
        ['kondisi', 'Kondisi mesin terlihat', 'Buka daftar mesin, atau pindai stiker QR di mesinnya.'],
        ['hasil', 'Hasil produksi terkumpul', 'Hasil dan reject per jam dijumlahkan per hari dan per mesin.'],
        ['rekap', 'Rekap siap untuk rapat', 'Saring menurut waktu atau line, lalu unduh ke Excel atau PDF.'],
    ];
    // Denah pembuka: tahap laporan CNC Milling 3, lalu mesin lain yang bisa dipilih.
    $denah = App\Support\Iso::pabrik();
    $tahap = [
        ['08.12', 'Dilaporkan', 'Andi melaporkan spindle bergetar dari HP di samping mesin.', 'warning'],
        ['08.20', 'Disetujui', 'Rina menyetujui laporan. Dimas mendapat pemberitahuan.', 'thumbs-up'],
        ['08.31', 'Diperbaiki', 'Dimas mengganti bearing dan mencatat penyebabnya.', 'wrench'],
        ['10.05', 'Selesai', 'Mesin beroperasi lagi. Riwayatnya tersimpan di data mesin.', 'check'],
    ];
    // [nama, kelas, kondisi, isi, x, y, z]
    $mesin = [
        ['Reflow Oven 1', 'baik', 'Baik', 'Tidak ada laporan terbuka. Perbaikan terakhir 12 Desember.', 515, 138, 150],
        ['Injection Press 1', 'baik', 'Baik', 'Tidak ada laporan terbuka. Perbaikan terakhir 20 November.', 135, 406, 176],
        ['CNC Milling 4', 'ringan', 'Rusak Ringan', 'Masih bisa dipakai. Pendingin menunggu diganti sore ini.', 515, 406, 158],
        ['Reflow Oven 2', 'baik', 'Baik', 'Tidak ada laporan terbuka. Perbaikan terakhir 18 Desember.', 825, 414, 150],
    ];
    $alur = [
        ['08.12', 'AS', 'Andi Saputra', 'Operator', 'Melaporkan spindle CNC Milling 3 yang bergetar, langsung dari HP di samping mesin.', 'Dilaporkan', '#f59e0b'],
        ['08.20', 'RK', 'Rina Kartika', 'Leader Area', 'Memeriksa laporan dan menyetujuinya. Teknisi di line itu mendapat pemberitahuan.', 'Disetujui', '#3b82f6'],
        ['08.31', 'DP', 'Dimas Prasetyo', 'Teknisi', 'Mengambil laporan, mengganti bearing, dan mencatat penyebab serta tindakannya.', 'Diperbaiki', '#8b5cf6'],
        ['10.05', 'RK', 'Rina Kartika', 'Leader Area', 'Memverifikasi hasil perbaikan. Durasi dan riwayatnya tersimpan di data mesin.', 'Selesai', '#10b981'],
    ];
    // Empat pertama tampil di strip, sisanya dibuka lewat tombol.
    $fitur = [
        ['verifikasi', 'Verifikasi laporan', 'Laporan paling mendesak tampil paling atas, siap disetujui atau ditolak Leader.'],
        ['mesin', 'Data mesin dan QR', 'Setiap mesin punya stiker QR untuk melihat kondisi dan membuat laporan.'],
        ['produksi', 'Hasil produksi', 'Isian operator terkumpul otomatis per hari dan per mesin.'],
        ['analitik', 'Laporan dan analitik', 'Mesin dan line yang paling sering bermasalah terlihat dalam grafik.'],
        ['teknisi', 'Antrean teknisi', 'Satu laporan dipegang satu teknisi, dari diambil sampai selesai.'],
        ['data-mesin', 'Data mesin per jam', 'Operator mengisi hasil dan reject tiap jam dari samping mesin.'],
        ['jadwal', 'Kalender jadwal', 'Rotasi shift disusun sekali dan terlihat oleh semua karyawan.'],
        ['pesan', 'Pesan', 'Koordinasi antarkaryawan tanpa berpindah aplikasi.'],
    ];
    // [kemampuan, role yang memilikinya]
    $semua = array_keys($peran);
    $akses = [
        ['Melaporkan kerusakan mesin', ['operator']],
        ['Menyetujui dan menutup laporan', ['leader']],
        ['Mengerjakan perbaikan', ['teknisi']],
        ['Mengelola data mesin dan stiker QR', ['ms']],
        ['Mengelola akun, line, dan shift', ['data-entry']],
        ['Melihat analitik semua laporan', ['ceo']],
        ['Membaca audit log', ['data-entry', 'ceo']],
        ['Melihat jadwal sendiri dan berkirim pesan', $semua],
    ];
    $aman = [
        ['scroll', 'Perubahan penting tercatat', 'Audit log menyimpan siapa yang mengubah, kapan, dan apa yang berubah.'],
        ['lock-key', 'Tindakan berisiko dikonfirmasi ulang', 'Reset password atau ganti role meminta password sekali lagi.'],
        ['archive', 'Riwayat tidak ikut hilang', 'Akun karyawan yang keluar bisa diarsipkan. Laporan lamanya tetap tersimpan.'],
    ];
    if ($demo) $aman[] = ['shield-check', 'Demo terpisah dari data perusahaan', 'Demo di halaman ini hanya berisi data contoh.'];
    $mulai = [
        ['temu', 'Jadwalkan demo', 'Kami tunjukkan aplikasinya dengan contoh yang mirip kondisi pabrik Anda.'],
        ['qr', 'Siapkan data', 'Data mesin dan karyawan bisa diimpor dari Excel, lalu stiker QR dicetak.'],
        ['line', 'Mulai dari satu line', 'Coba dulu di satu line. Setelah terbiasa, lanjutkan ke line lain.'],
    ];
    $tanya = [
        ['Apakah harus memasang aplikasi?', 'Tidak perlu. LaporIN dibuka lewat browser di HP, tablet, atau komputer.'],
        ['Bagaimana karyawan mendapat akun?', 'Data Entry di perusahaan Anda yang membuatkan akun, satu per satu atau lewat import Excel.'],
        ['Data mesin lama bisa dipindahkan?', 'Bisa. Data mesin, karyawan, dan hasil produksi dapat diimpor dari Excel.'],
        ['Apakah menu semua orang sama?', 'Tidak. Setiap role hanya melihat menu sesuai tugasnya, dan izinnya bisa diatur.'],
        ['Tersedia bahasa Inggris?', 'Tersedia. Bahasa dan mode gelap bisa dipilih tiap pengguna.'],
    ];
    if ($demo) array_splice($tanya, 4, 0, [['Apakah data demo aman?', 'Aman. Anda mencoba di salinan data contoh yang hanya Anda lihat, lalu salinan itu dihapus otomatis.']]);
    $ringkas = 'Catat kerusakan mesin pabrik dari laporan operator sampai perbaikannya selesai. ' . ($demo ? 'Coba demonya langsung di browser, tanpa akun.' : 'Bisa dibuka dari HP, tablet, dan komputer.');
    // Keterangan untuk mesin pencari.
    $data = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'Organization', '@id' => url('/') . '#organisasi', 'name' => 'LaporIN', 'url' => url('/'), 'logo' => asset('android-chrome-512x512.png')],
        ['@type' => 'WebSite', 'name' => 'LaporIN', 'url' => url('/'), 'inLanguage' => 'id', 'publisher' => ['@id' => url('/') . '#organisasi']],
        ['@type' => 'SoftwareApplication', 'name' => 'LaporIN', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'url' => url('/'), 'image' => asset('images/situs/pratinjau.jpg'), 'description' => $ringkas, 'featureList' => array_column($fitur, 1), 'publisher' => ['@id' => url('/') . '#organisasi']],
    ]];
    $wajah = [1 => ['smiley-angry', 'Tidak puas'], 2 => ['smiley-sad', 'Kurang puas'], 3 => ['smiley-meh', 'Biasa saja'], 4 => ['smiley', 'Puas'], 5 => ['smiley-wink', 'Sangat puas']];
    $angka = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
@endphp
<!doctype html>
<html lang="id" data-tema="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <title>LaporIN, laporan kerusakan mesin untuk pabrik</title>
    <meta name="description" content="{{ $ringkas }}">
    <link rel="canonical" href="{{ url('/') }}">
    <script type="application/ld+json">{!! json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="LaporIN">
    <meta property="og:locale" content="id_ID">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:title" content="Mesin ngadat? Laporin aja.">
    <meta property="og:description" content="{{ $ringkas }}">
    <meta property="og:image" content="{{ asset('images/situs/pratinjau.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Ilustrasi lantai pabrik dengan satu mesin yang dilaporkan rusak">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.tampilan')
    @vite(['resources/css/situs.css', 'resources/css/lantai.css', 'resources/js/situs.js'])
    <script>
        // Gambar fitur mengikuti tema dan bahasa. Dijalankan sebelum gambarnya sempat diunduh.
        function pasangGambar() {
            var akar = document.documentElement, map = (akar.lang === 'en' ? 'en' : 'id') + (akar.dataset.tema === 'gelap' ? '-gelap' : '');
            document.querySelectorAll('[data-g]').forEach(function (el) {
                var alamat = el.dataset.g.replace(/\{\}/g, '/images/situs/' + map);
                if (el.tagName === 'SOURCE') el.srcset = alamat;
                else el.src = alamat;
            });
        }
    </script>
</head>
<body>
@include('components.situs.warna')
<a href="#isi" class="s-lewati">Langsung ke isi</a>

<header class="s-nav">
    <div class="s-lebar">
        <a href="#atas" class="s-logo"><x-situs.logo /></a>
        <nav aria-label="Navigasi utama">
            @foreach($menu as $id => $nama)<a href="#{{ $id }}">{{ $nama }}</a>@endforeach
        </nav>
        <div class="s-alat">
            <div class="s-pilih" role="group" aria-label="Bahasa"><button type="button" data-bahasa="id" data-asli aria-label="ID, Indonesia">ID</button><button type="button" data-bahasa="en" data-asli aria-label="EN, English">EN</button></div>
            <button type="button" class="s-tema" data-tema-ganti aria-label="Mode gelap" aria-pressed="false"><x-ph name="moon" class="ke-gelap" /><x-ph name="sun" class="ke-terang" /></button>
        </div>
        <a href="{{ $masuk }}" class="s-masuk">{{ $kataMasuk }}</a>
        <a href="#kontak" class="s-btn utama">Jadwalkan demo</a>
        <button type="button" class="s-buka" popovertarget="menu" aria-label="Menu"><x-ph name="list" /></button>
    </div>
    <div id="menu" class="s-menu" popover>
        @foreach($menu as $id => $nama)<a href="#{{ $id }}">{{ $nama }}</a>@endforeach
        <a href="{{ $masuk }}">{{ $kataMasuk }}</a>
        <div class="s-alat">
            <span>Bahasa</span>
            <div class="s-pilih" role="group" aria-label="Bahasa"><button type="button" data-bahasa="id" data-asli>Indonesia</button><button type="button" data-bahasa="en" data-asli>English</button></div>
            <span>Tema</span>
            <div class="s-pilih" role="group" aria-label="Tema"><button type="button" data-tema-ke="terang"><x-ph name="sun" />Terang</button><button type="button" data-tema-ke="gelap"><x-ph name="moon" />Gelap</button></div>
        </div>
    </div>
</header>

<main id="isi">
    <section class="k-atas" id="atas" data-adegan data-denah data-tahap="0" aria-labelledby="j-atas">
        <div class="s-lebar"><div class="k-kata">
            <h1 id="j-atas">Mesin ngadat?<br>Laporin aja.</h1>
            <p>LaporIN mencatat kerusakan mesin dari laporan operator sampai perbaikannya selesai, dan memberi tahu orang yang harus menanganinya.</p>
            <div class="s-aksi">
                <a href="#kontak" class="s-btn utama besar">Jadwalkan demo</a>
                @if($demo)<a href="#demo" class="s-btn garis besar">Coba sendiri</a>@else<a href="#alur" class="s-btn garis besar">Lihat cara kerja</a>@endif
            </div>
        </div></div>
        <div class="k-denah" role="group" aria-label="Contoh lantai pabrik, pilih mesin untuk melihat kondisinya">
            {{ $denah->svg() }}
            <button type="button" class="k-pin cerita" style="{{ $denah->persen(135, 138, 160) }}" aria-pressed="true" aria-label="CNC Milling 3">@foreach($tahap as [, , , $ikon])<x-ph :name="$ikon" />@endforeach</button>
            @foreach($mesin as [$nama, $kelas, $kondisi, $isi, $x, $y, $z])
                <button type="button" class="k-pin {{ $kelas }}" style="{{ $denah->persen($x, $y, $z) }}" aria-pressed="false" aria-label="{{ $nama }}" data-kondisi="{{ $kondisi }}" data-isi="{{ $isi }}"><x-ph :name="$kelas === 'baik' ? 'check' : 'warning'" /></button>
            @endforeach
        </div>
        <div class="k-kartu" data-kartu data-nama="CNC Milling 3">
            <header><h2 data-asli>CNC Milling 3</h2><time>08.12</time></header>
            <b>Dilaporkan</b>
            <p>{{ $tahap[0][2] }}</p>
            <small>Data contoh. Pilih mesin lain di denah.</small>
        </div>
        <template>@foreach($tahap as [$jam, $status, $isi])<i data-jam="{{ $jam }}" data-status="{{ $status }}" data-isi="{{ $isi }}"></i>@endforeach</template>
    </section>

    <section class="s-ikrar" aria-label="Ringkasan">
        <p class="s-lebar">Operator melapor dari HP. Teknisi tahu mesin mana yang harus didahulukan. Anda tahu kondisi pabrik tanpa menunggu rekap.</p>
    </section>

    <section class="k-aplikasi" aria-label="Tampilan aplikasi">
        <div class="s-panggung s-lebar">
            <picture><source media="(max-width: 639px)" data-g="{}/role-leader.webp" width="1200" height="750"><img class="s-layar" data-g="{}/leader-besar.webp" width="1920" height="1200" alt="Dashboard Leader Area di LaporIN" loading="lazy"></picture>
            <img class="s-hp" data-g="{}/hp-data-mesin.webp" width="640" height="1385" alt="Halaman Data Mesin di HP operator" loading="lazy">
        </div>
    </section>

    <section class="s-bagian" id="manfaat" aria-labelledby="j-manfaat">
        <div class="s-lebar">
            <div class="s-kepala"><h2 id="j-manfaat">Yang berubah di pabrik Anda</h2></div>
            <ul class="k-petak" data-pasang>
                @foreach($manfaat as [$gambar, $judul, $isi])<li><h3>{{ $judul }}</h3><p>{{ $isi }}</p>{{ App\Support\Iso::adegan($gambar)->svg() }}</li>@endforeach
            </ul>
        </div>
    </section>

    <section class="s-bagian abu" id="alur" aria-labelledby="j-alur">
        <div class="d-lintas"><div class="d-layar">
        <div class="s-lebar d-dua" data-adegan data-tahap="0">
            <div class="d-kiri">
                <h2 id="j-alur">Satu laporan, dari masuk sampai mesin beroperasi lagi</h2>
                <div class="d-jam" aria-hidden="true">@foreach(str_split('08.12') as $h)<span @class(['titik' => $h === '.'])>{{ $h }}</span>@endforeach</div>
                <div class="d-langkah" role="group" aria-label="Pilih tahap">
                    @foreach($alur as [$jam, , , $sebagai, , $status, $warna])
                        <button type="button" style="--w: {{ $warna }}" data-jam="{{ $jam }}" @if($loop->first) aria-current="step" @endif><i></i><span><b>{{ $status }}</b><span>{{ $sebagai }}</span></span></button>
                    @endforeach
                </div>
            </div>
            <div class="d-panggung">
                <div class="d-lantai" aria-hidden="true">{{ App\Support\Iso::tahap()->svg() }}</div>
                <div class="d-hp">
                    @foreach($alur as $i => [, , , , , $status])<img data-g="{}/hp-tahap-{{ $i + 1 }}.webp" width="640" height="755" alt="Halaman Detail Laporan, tahap {{ $status }}" loading="lazy" decoding="async">@endforeach
                </div>
                <div class="d-teks">
                    @foreach($alur as [$jam, $inisial, $siapa, $sebagai, $kata, $status])
                        <article class="d-isi">
                            <header><span class="s-inisial" aria-hidden="true">{{ $inisial }}</span><h3><span data-asli>{{ $siapa }}</span><small>{{ $sebagai }}</small></h3><time>{{ $jam }}</time></header>
                            <p>{{ $kata }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
        </div></div>
    </section>

    <section class="s-bagian" id="fitur" aria-labelledby="j-fitur">
        <div class="z-lintas"><div class="z-layar">
        <div class="s-lebar s-kepala s-sejajar">
            <div>
                <h2 id="j-fitur">Fitur untuk setiap bagian</h2>
                <p>Tampilan asli dengan data contoh. Buka fiturnya satu per satu, lalu pilih gambarnya untuk memperbesar.</p>
            </div>
            <div class="z-kendali">
                <button type="button" data-geser="-1" aria-label="Fitur sebelumnya"><x-ph name="arrow-left" /></button>
                <button type="button" data-geser="1" aria-label="Fitur berikutnya"><x-ph name="arrow-right" /></button>
            </div>
        </div>
        <div class="z-rel" tabindex="0" role="group" aria-label="Gambar fitur, geser ke samping">
            @foreach(array_slice($fitur, 0, 4) as $i => [$file, $nama, $isi])
                <figure class="z-kartu" data-i="{{ $i }}" style="--i: {{ $i }}">
                    <button type="button" data-besar="{{ $i }}" aria-label="Perbesar gambar {{ $nama }}"><picture><source media="(max-width: 639px)" data-g="{}/hp-{{ $file }}.webp" width="640" height="1385"><img data-g="{}/{{ $file }}.webp" width="1920" height="1200" alt="Halaman {{ $nama }}" loading="lazy" decoding="async" draggable="false"></picture><span><x-ph name="magnifying-glass-plus" /></span></button>
                    <span class="z-tegak" aria-hidden="true">{{ $nama }}</span>
                    <figcaption><h3>{{ $nama }}</h3><p>{{ $isi }}</p></figcaption>
                </figure>
            @endforeach
        </div>
        <div class="s-lebar z-titik" aria-hidden="true">@foreach(range(1, 4) as $satu)<i></i>@endforeach</div>
        </div></div>
        <div class="s-lebar z-sisa">
            <button type="button" class="s-btn garis" aria-expanded="false" aria-controls="fitur-lain">Lihat 4 fitur lainnya</button>
            <div class="z-lain" id="fitur-lain" hidden>
                @foreach(array_slice($fitur, 4) as $i => [$file, $nama, $isi])
                    <figure class="z-mini">
                        <button type="button" data-besar="{{ $i + 4 }}" aria-label="Perbesar gambar {{ $nama }}"><img data-g="{}/{{ $file }}.webp" width="1920" height="1200" alt="Halaman {{ $nama }}" loading="lazy" decoding="async"></button>
                        <figcaption><h3>{{ $nama }}</h3><p>{{ $isi }}</p></figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <section class="s-bagian abu" id="keamanan" aria-labelledby="j-keamanan">
        <div class="s-lebar">
            <div class="s-kepala">
                <h2 id="j-keamanan">Setiap orang hanya melihat bagiannya</h2>
                <p>Ini pembagian bawaannya. Role dan izinnya bisa diubah mengikuti struktur perusahaan Anda.</p>
            </div>
            <div class="a-akses">
                <div class="a-peran" role="group" aria-label="Pilih role">
                    @foreach($peran as $kunci => $satu)<button type="button" data-peran="{{ $kunci }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><x-ph :name="$satu['ikon']" />{{ $satu['nama'] }}</button>@endforeach
                </div>
                <ul class="a-izin">
                    @foreach($akses as [$bisa, $siapa])
                        <li data-siapa="{{ implode(' ', $siapa) }}" @class(['bisa' => in_array(array_key_first($peran), $siapa, true)])><span class="a-tanda"><x-ph name="check" /><x-ph name="lock-simple" /></span><b>{{ $bisa }}</b><small>@if(count($siapa) === count($peran))<span>Semua role</span>@else @foreach($siapa as $k)<span>{{ $peran[$k]['nama'] }}</span>@endforeach @endif</small></li>
                    @endforeach
                </ul>
            </div>
            <ul class="a-daftar">
                @foreach($aman as [$ikon, $judul, $isi])<li><x-ph :name="$ikon" /><div><h3>{{ $judul }}</h3><p>{{ $isi }}</p></div></li>@endforeach
            </ul>
        </div>
    </section>

    @if($demo)
    <section class="s-bagian s-demo" id="demo" aria-labelledby="j-demo">
        <div class="s-lebar">
            <div class="s-kepala">
                <h2 id="j-demo">Coba langsung, tanpa akun</h2>
                <p>Ini aplikasi yang sebenarnya dengan data contoh yang hanya Anda lihat. Kirim laporan sebagai Operator, lalu masuk sebagai Leader Area untuk menyetujuinya.</p>
            </div>
            @if(session('kabar'))<p class="s-kabar" role="status">{{ session('kabar') }}</p>@endif
            <div class="r-daftar">
                @foreach($peran as $kunci => $satu)
                    <h3><button type="button" class="r-nama" id="r-{{ $kunci }}" aria-controls="p-{{ $kunci }}" aria-expanded="{{ $loop->first ? 'true' : 'false' }}">
                        <x-ph :name="$satu['ikon']" />
                        <span>{{ $satu['nama'] }}@if(in_array($kunci, $sudahDicoba, true))<small>Sudah dicoba</small>@endif</span>
                        <x-ph name="caret-down" class="r-panah" />
                    </button></h3>
                    <div class="r-panel" id="p-{{ $kunci }}" role="region" aria-labelledby="r-{{ $kunci }}" @if(!$loop->first) hidden @endif>
                        <picture><source media="(max-width: 639px)" data-g="{}/hp-role-{{ $kunci }}.webp" width="640" height="1385"><img data-g="{}/role-{{ $kunci }}.webp" width="1200" height="750" alt="Dashboard {{ $satu['nama'] }}" loading="lazy" decoding="async"></picture>
                        <div class="r-isi">
                            <div>
                                <p>{{ $satu['tugas'] }}</p>
                                <form method="POST" action="{{ route('demo.mulai', $kunci) }}">
                                    @csrf
                                    <button type="submit" class="s-btn lime besar">Masuk sebagai {{ $satu['nama'] }}</button>
                                </form>
                            </div>
                            <div>
                                <h4>{{ $satu['judul'] }}</h4>
                                <ol>@foreach($satu['langkah'] as [, $teks])<li>{{ $teks }}</li>@endforeach</ol>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="r-masukan">Sudah mencoba? <a href="#masukan">Beri masukan</a></p>
        </div>
    </section>
    @endif

    @if($hasil)
    <section class="s-bagian" id="hasil" aria-labelledby="j-hasil">
        <div class="s-lebar">
            <div class="s-kepala">
                <h2 id="j-hasil">Hasil pengujian demo</h2>
                <p>Dihitung otomatis dari orang yang mencoba demo dan mengisi masukan.</p>
            </div>
            <dl class="h-angka">
                <div><dt>Skenario selesai</dt><dd>{{ $hasil['berhasil'] }}%</dd><dd>{{ $angka($hasil['selesai']) }} dari {{ $angka($hasil['mulai']) }} skenario selesai</dd></div>
                <div><dt>Jumlah penguji</dt><dd>{{ $angka($hasil['penguji']) }}</dd><dd>{{ $angka($hasil['mulai']) }} kali demo dibuka</dd></div>
                <div><dt>Kepuasan</dt><dd>{{ $angka($hasil['puas'], 1) }}</dd><dd>dari 5</dd></div>
                <div><dt>Berminat memakai</dt><dd>{{ $hasil['minat'] }}%</dd><dd>{{ $angka($hasil['tertarik']) }} dari {{ $angka($hasil['jawaban']) }} orang menjawab ya</dd></div>
            </dl>
        </div>
    </section>
    @endif

    <section class="s-bagian" id="mulai" aria-labelledby="j-mulai">
        <div class="s-lebar">
            <div class="s-kepala"><h2 id="j-mulai">Tiga langkah untuk mulai</h2></div>
            <ol class="l-langkah" data-pasang>@foreach($mulai as [$gambar, $judul, $isi])<li><div>{{ App\Support\Iso::adegan($gambar)->svg() }}</div><h3>{{ $judul }}</h3><p>{{ $isi }}</p></li>@endforeach</ol>
        </div>
    </section>

    <section class="s-bagian s-tanya" id="tanya" aria-labelledby="j-tanya">
        <div class="s-lebar q-dua" data-adegan>
            <div class="q-lapo">
                <div><h2 id="j-tanya">Tanya Lapo</h2><p>Lapo adalah asisten di halaman ini. Pilih pertanyaannya, jawabannya langsung muncul.</p></div>
                <x-situs.lapo rupa="404" kelas="biru" />
            </div>
            <div class="q-kotak">
                <div class="q-obrolan" role="log" aria-label="Obrolan dengan Lapo" tabindex="0" data-lenis-prevent>
                    <p class="q-jawab">Halo, saya Lapo. Apa yang ingin Anda ketahui?</p>
                </div>
                <div class="q-pilih" role="group" aria-label="Pilih pertanyaan">
                    @foreach($tanya as [$q, $a])<button type="button" data-jawab="{{ $a }}">{{ $q }}</button>@endforeach
                </div>
                <noscript><dl>@foreach($tanya as [$q, $a])<dt>{{ $q }}</dt><dd>{{ $a }}</dd>@endforeach</dl></noscript>
            </div>
        </div>
    </section>

    <section class="s-bagian abu" id="kontak" aria-labelledby="j-kontak">
        <div class="s-lebar m-dua">
            <div class="m-kata">
                <h2 id="j-kontak">Jadwalkan demo untuk tim Anda</h2>
                <p>Isi data singkat ini. Kami akan menghubungi Anda untuk menentukan waktunya.</p>
                <ul class="m-kontak">
                    <li><a href="mailto:laporin.project@gmail.com"><x-ph name="envelope-simple" /><span>Email<b>laporin.project@gmail.com</b></span></a></li>
                    <li><a href="https://www.instagram.com/laporin_" target="_blank" rel="noopener"><x-ph name="instagram-logo" /><span>Instagram<b>@@laporin_</b></span></a></li>
                </ul>
            </div>
            <form class="m-form" method="POST" action="{{ route('situs.kontak') }}" data-form="Kirim permintaan" novalidate>
                @csrf
                <div class="m-pasang">
                    <div class="m-isian" data-isian="nama"><label for="t-nama">Nama</label><input id="t-nama" name="nama" maxlength="80" autocomplete="name" required></div>
                    <div class="m-isian" data-isian="perusahaan"><label for="t-perusahaan">Perusahaan</label><input id="t-perusahaan" name="perusahaan" maxlength="120" autocomplete="organization" required></div>
                    <div class="m-isian" data-isian="email"><label for="t-email">Email</label><input id="t-email" name="email" type="email" maxlength="120" autocomplete="email" required></div>
                    <div class="m-isian" data-isian="telepon"><label for="t-telepon">Nomor WhatsApp <small>opsional</small></label><input id="t-telepon" name="telepon" type="tel" maxlength="25" autocomplete="tel"></div>
                </div>
                <div class="m-isian" data-isian="mesin">
                    <label for="t-mesin">Jumlah mesin <small>opsional</small></label>
                    <select id="t-mesin" name="mesin"><option value="">Belum tahu</option>@foreach($jumlahMesin as $k => $nama)<option value="{{ $k }}">{{ $nama }}</option>@endforeach</select>
                </div>
                <div class="m-isian" data-isian="pesan"><label for="t-pesan">Yang ingin dibahas <small>opsional</small></label><textarea id="t-pesan" name="pesan" rows="3" maxlength="1000"></textarea></div>
                <input type="text" name="situs_web" class="m-jebak" tabindex="-1" autocomplete="off" aria-hidden="true">
                <p class="m-galat" role="alert" hidden></p>
                <button type="submit" class="s-btn utama besar">Kirim permintaan</button>
                <small class="m-catatan">Data ini hanya dibaca tim LaporIN untuk menghubungi Anda. <a href="{{ route('situs.privasi') }}">Kebijakan privasi</a></small>
                <div class="m-beres" hidden tabindex="-1"><x-ph name="check-circle" /><h3>Permintaan terkirim</h3><p>Kami akan menghubungi Anda lewat email atau WhatsApp yang Anda isi.</p></div>
            </form>
        </div>
    </section>
</main>

<footer class="s-kaki">
    <div class="s-lebar s-kaki-isi">
        <div>
            <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" width="136" height="32" loading="lazy">
            <p>Laporan kerusakan mesin untuk pabrik.</p>
        </div>
        <nav aria-label="Navigasi kaki">@foreach($menu + ['tanya' => 'Pertanyaan'] + ($demo ? ['masukan' => 'Beri masukan'] : []) + ['kontak' => 'Jadwalkan demo'] as $id => $nama)<a href="#{{ $id }}">{{ $nama }}</a>@endforeach</nav>
        <ul>
            <li><a href="mailto:laporin.project@gmail.com"><x-ph name="envelope-simple" />laporin.project@gmail.com</a></li>
            <li><a href="https://www.instagram.com/laporin_" target="_blank" rel="noopener"><x-ph name="instagram-logo" />@@laporin_</a></li>
        </ul>
    </div>
    <div class="s-lebar s-kaki-bawah">
        <p>&copy; {{ date('Y') }} LaporIN <a href="{{ route('situs.privasi') }}">Kebijakan privasi</a></p>
        <button type="button" id="mampir" popovertarget="mampir-isi"><x-ph name="users" /><span><b data-mampir>&ndash;</b> pengunjung</span></button>
    </div>
    <div id="mampir-isi" class="s-mampir" popover>
        <h2><span data-mampir>&ndash;</span> pengunjung</h2>
        <p><b data-mampir-kini>0</b> di antaranya hari ini</p>
        <div class="s-mampir-graf" role="img" aria-label="Pengunjung 7 hari terakhir"></div>
        <small>Satu perangkat dihitung satu kali. Kami tidak menyimpan alamat IP.</small>
    </div>
</footer>

@if($demo)
<dialog class="m-dialog" id="masukan" aria-labelledby="j-masukan">
    <form class="m-form" method="POST" action="{{ route('situs.masukan') }}" data-form="Kirim masukan" novalidate data-lenis-prevent>
        @csrf
        <header><h2 id="j-masukan">Beri masukan</h2><button type="button" data-tutup-dialog aria-label="Tutup"><x-ph name="x" /></button></header>
        <fieldset data-isian="kategori">
            <legend>Jenis masukan</legend>
            <div class="m-minat">@foreach($kategori as $k => [$nama, , $petunjuk])<label><input type="radio" name="kategori" value="{{ $k }}" data-petunjuk="{{ $petunjuk }}">{{ $nama }}</label>@endforeach</div>
        </fieldset>
        <fieldset data-isian="puas">
            <legend>Seberapa puas Anda dengan demonya?</legend>
            <div class="m-wajah">
                @foreach($wajah as $n => [$ikon, $nama])<label><input type="radio" name="puas" value="{{ $n }}"><x-ph :name="$ikon" /><span>{{ $nama }}</span></label>@endforeach
            </div>
        </fieldset>
        <fieldset data-isian="minat">
            <legend>Apakah Anda berminat memakainya di tempat kerja?</legend>
            <div class="m-minat">@foreach(['ya' => 'Ya', 'mungkin' => 'Mungkin', 'tidak' => 'Tidak'] as $v => $nama)<label><input type="radio" name="minat" value="{{ $v }}">{{ $nama }}</label>@endforeach</div>
        </fieldset>
        <div class="m-isian" data-isian="pesan"><label for="m-pesan">Masukan Anda</label><textarea id="m-pesan" name="pesan" rows="4" maxlength="1000"></textarea></div>
        <div class="m-isian" data-isian="peran">
            <label for="m-peran">Role yang dibahas <small>opsional</small></label>
            <select id="m-peran" name="peran"><option value="">Semua atau umum</option>@foreach($peran as $k => $satu)<option value="{{ $k }}" @selected(count($sudahDicoba) && end($sudahDicoba) === $k)>{{ $satu['nama'] }}</option>@endforeach</select>
        </div>
        <div class="m-pasang">
            <div class="m-isian" data-isian="nama"><label for="m-nama">Nama <small>opsional</small></label><input id="m-nama" name="nama" maxlength="80" autocomplete="name"></div>
            <div class="m-isian" data-isian="email"><label for="m-email">Email <small>opsional</small></label><input id="m-email" name="email" type="email" maxlength="120" autocomplete="email"></div>
        </div>
        <input type="text" name="situs_web" class="m-jebak" tabindex="-1" autocomplete="off" aria-hidden="true">
        <p class="m-galat" role="alert" hidden></p>
        <button type="submit" class="s-btn utama besar">Kirim masukan</button>
        <div class="m-beres" hidden tabindex="-1"><x-ph name="check-circle" /><h3>Masukan terkirim</h3><p>Terima kasih. Tim LaporIN akan membacanya.</p><button type="button" class="s-btn garis" data-tutup-dialog>Tutup</button></div>
    </form>
</dialog>
@endif

<dialog class="v" id="besar" aria-label="Gambar fitur">
    <header><h2></h2>
        <div>
            <button type="button" data-zoom="-1" aria-label="Perkecil"><x-ph name="magnifying-glass-minus" /></button>
            <output>100%</output>
            <button type="button" data-zoom="1" aria-label="Perbesar"><x-ph name="magnifying-glass-plus" /></button>
        </div>
        <button type="button" data-tutup aria-label="Tutup"><x-ph name="x" /></button>
    </header>
    <div class="v-bidang"><img alt="" draggable="false"></div>
    <footer><button type="button" data-ganti="-1" aria-label="Gambar sebelumnya"><x-ph name="arrow-left" /></button><p></p><button type="button" data-ganti="1" aria-label="Gambar berikutnya"><x-ph name="arrow-right" /></button></footer>
</dialog>
<script>pasangGambar();</script>
</body>
</html>
