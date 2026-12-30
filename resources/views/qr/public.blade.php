@extends('layouts.qr')

@php
    use App\Support\Formatter;

    $user = auth()->user();
    $bolehKelola = (bool) $user?->hasPermission('mesin.update');
    $bolehRiwayat = (bool) $user?->hasPermission('mesin.read');
    $adaPilihan = $jadwalCheckIn || $bolehLapor || $memegangMesin || $bolehKelola || $bolehRiwayat;
    $tempat = collect([$mesin->line?->nama_line_produksi, $mesin->line?->gedung?->nama_gedung])->filter()->join(', ');
@endphp

@section('title', $mesin->kode_mesin)

@section('content')
    <section class="q-id">
        <h1>{{ $mesin->kode_mesin }}</h1>
        <p>{{ $mesin->nama_mesin }}</p>
        <small>{{ $tempat ?: '-' }}</small>
        <x-status-tag :badge="Formatter::kondisiMesinBadge($mesin->kondisi_mesin)" />
    </section>

    {{-- Tamu juga melihat status laporan supaya tidak login sia-sia, tetapi tanpa isi laporannya. --}}
    @if($laporanBerjalan)
        <section class="q-ket kuning">
            <b>Kerusakan sudah dilaporkan</b>
            Dilaporkan {{ Formatter::tanggal($laporanBerjalan->tanggal_lapor) }}. Tidak perlu melapor lagi.
            <x-status-tag :badge="Formatter::statusLaporanBadge($laporanBerjalan->status_laporan)" />
        </section>
    @endif

    @guest
        <div class="q-pilih">
            <x-mesin.pilihan :url="route('login', ['redirect' => route('qr.handle', $mesin->qr_token, false)])" icon="sign-in" judul="Masuk ke LaporIN" utama>
                {{ $laporanBerjalan ? 'Untuk check in atau melihat laporan' : 'Untuk check in atau melaporkan kerusakan' }}
            </x-mesin.pilihan>
        </div>
        <p class="q-sub">Setelah masuk, Anda kembali ke mesin ini.</p>
    @else
        @if($diLuarLine)
            <section class="q-ket">
                <b>Mesin ini di luar line Anda</b>
                Anda tidak bisa check in atau melapor di sini. Kalau penempatan Anda sudah berubah, hubungi Data Entry.
            </section>
        @endif

        @if($pemegang)
            <section class="q-ket">
                <b>Mesin ini sedang dipakai {{ $pemegang }}</b>
                Anda baru bisa check in di sini setelah ia check out.
            </section>
        @endif

        <div class="q-pilih">
            @if($laporanBerjalan)
                @can('view', $laporanBerjalan)
                    <x-mesin.pilihan :url="route('laporan.show', $laporanBerjalan->id_laporan_kerusakan)" icon="file-text" judul="Lihat laporannya">Pantau proses perbaikan</x-mesin.pilihan>
                @endcan
            @endif
            @if($jadwalCheckIn)
                <x-mesin.pilihan :url="route('operator.checkin.index', ['qr_token' => $mesin->qr_token])" icon="sign-in" judul="Check in di mesin ini" :utama="!$laporanBerjalan">
                    {{ Formatter::shift($jadwalCheckIn['shift']->nama_shift) }}, ditutup pukul {{ $jadwalCheckIn['check_in_ditutup_at']->format('H:i') }}
                </x-mesin.pilihan>
            @endif
            @if($bolehLapor)
                <x-mesin.pilihan :url="route('laporan.create', ['mesin' => $mesin->id_mesin])" icon="warning" tone="red" judul="Laporkan kerusakan">Mesin rusak atau tidak normal</x-mesin.pilihan>
            @endif
            @if($memegangMesin)
                <x-mesin.pilihan :url="route('operator.machine-data.index')" icon="clipboard-text" judul="Isi data mesin">Anda sedang memegang mesin ini</x-mesin.pilihan>
            @endif
            @if($bolehKelola)
                <x-mesin.pilihan :url="route('mesin.edit', $mesin)" icon="cpu" judul="Kelola mesin">Ubah data, kondisi, atau QR</x-mesin.pilihan>
            @endif
            @if($bolehRiwayat)
                <x-mesin.pilihan :url="route('mesin.riwayat.show', ['mesin' => $mesin, 'periode' => 365])" icon="clock-counter-clockwise" tone="amber" judul="Riwayat kerusakan">Kerusakan dan perbaikan mesin ini</x-mesin.pilihan>
            @endif
        </div>

        @unless($adaPilihan || $diLuarLine || $pemegang || $laporanBerjalan)
            <section class="q-ket"><b>Tidak ada tindakan untuk Anda</b>Akun Anda hanya bisa melihat informasi mesin ini.</section>
        @endunless

        <a class="q-lain" href="{{ route('qr.scan') }}">Scan mesin lain</a>
    @endguest
@endsection
