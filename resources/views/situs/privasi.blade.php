@php
    $bagian = [
        ['Data yang kami terima', [
            'Form Jadwalkan demo: nama, perusahaan, email, nomor WhatsApp, jumlah mesin, dan pesan Anda. Nomor WhatsApp, jumlah mesin, dan pesan boleh dikosongkan.',
            'Form masukan: jenis masukan, penilaian, minat, dan isi masukan. Nama dan email boleh dikosongkan.',
            'Penghitung pengunjung: kode acak di cookie dan tanggal kunjungan. Penghitung ini tidak menyimpan alamat IP.',
            'Demo: role yang dicoba dan langkah yang diselesaikan.',
        ]],
        ['Untuk apa dipakai', [
            'Permintaan demo dipakai untuk menghubungi Anda dan menyiapkan contohnya.',
            'Masukan dan hasil demo dipakai untuk memperbaiki LaporIN. Yang ditampilkan di halaman depan hanya angka gabungannya.',
            'Data Anda tidak dijual dan tidak dipakai untuk iklan.',
        ]],
        ['Siapa yang bisa membacanya', [
            'Hanya tim LaporIN, lewat halaman yang dijaga password.',
            'Huruf di halaman ini dimuat dari Google Fonts, sehingga Google menerima alamat IP perangkat Anda.',
        ]],
        ['Berapa lama disimpan', [
            'Permintaan demo dan masukan disimpan paling lama 12 bulan, atau sampai Anda meminta dihapus.',
            'Cookie penghitung pengunjung berlaku 1 tahun. Anda bisa menghapusnya lewat pengaturan browser.',
            'Data yang Anda isi di dalam demo berada di salinan terpisah yang dihapus otomatis. Jangan masukkan data perusahaan yang sebenarnya ke dalam demo.',
        ]],
        ['Hak Anda', [
            'Anda boleh meminta salinan, perbaikan, atau penghapusan data Anda sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.',
        ]],
    ];
@endphp
<!doctype html>
<html lang="id" data-tema="terang">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kebijakan privasi - LaporIN</title>
    <meta name="description" content="Data apa yang diterima LaporIN dari halaman ini, untuk apa dipakai, dan cara meminta penghapusannya.">
    <link rel="canonical" href="{{ route('situs.privasi') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @include('partials.tampilan')
    @vite(['resources/css/situs.css', 'resources/css/lantai.css'])
</head>
<body>
<header class="p-kepala"><div class="s-lebar"><a href="/" class="s-logo"><x-situs.logo /></a><a href="/" class="s-btn garis">Kembali</a></div></header>
<main class="p-privasi">
    <h1>Kebijakan privasi</h1>
    <p>Berlaku untuk halaman depan dan demo LaporIN. Data di aplikasi yang dipakai perusahaan Anda diatur oleh perusahaan Anda sendiri.</p>
    @foreach($bagian as [$judul, $isi])
        <section><h2>{{ $judul }}</h2><ul>@foreach($isi as $satu)<li>{{ $satu }}</li>@endforeach</ul></section>
    @endforeach
    <p class="p-hubungi"><span>Kirim permintaan Anda ke</span> <a href="mailto:laporin.project@gmail.com">laporin.project@gmail.com</a></p>
    <small>Terakhir diperbarui 26 Desember 2026</small>
</main>
</body>
</html>
