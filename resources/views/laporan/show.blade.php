@extends('layouts.app')

@section('title', 'Detail Laporan')
@section('heading', 'Detail Laporan')
@section('subheading', collect([$laporan->mesin?->nama_mesin, $laporan->line?->nama_line_produksi])->filter()->implode(', '))
@section('bare_content', '1')

@section('content')
@php
    use App\Models\LaporanKerusakan;

    $user = auth()->user();
    $isTeknisi = $user->hasPermission('laporan.repair');
    $bisaVerifikasi = $user->hasPermission('laporan.verify');
    $sedangDikerjakan = in_array($laporan->status_laporan, LaporanKerusakan::STATUS_DIKERJAKAN, true);

    // Halaman asal dari ?from=, lalu halaman utama sesuai hak akses.
    [$backUrl, $backLabel] = match (true) {
        $bisaVerifikasi && request('from') === 'history' => [route('leader.laporan.history'), 'Riwayat Verifikasi'],
        $bisaVerifikasi && request('from') === 'pengalihan' => [route('leader.laporan.handover.index'), 'Pengalihan Teknisi'],
        request('from') === 'laporan' && $user->hasPermission('laporan.history') => [route('laporan.index'), 'Riwayat Laporan'],
        $isTeknisi && $user->hasPermission('laporan.queue') => [route('teknisi.laporan.index'), 'Antrean Teknisi'],
        $bisaVerifikasi => [route('leader.laporan.index'), 'Verifikasi Laporan'],
        default => [route('laporan.index'), 'Riwayat Laporan'],
    };

    $canTake = $isTeknisi && $laporan->status_laporan === 'disetujui_leader';
    // Hanya teknisi yang memegang laporan ini yang boleh memperbaruinya.
    $canUpdatePerbaikan = $isTeknisi && $sedangDikerjakan && $laporan->isResponsibleTechnician((int) $user->id_user);
    $canVerifyAwal = $bisaVerifikasi && $laporan->status_laporan === 'menunggu_verifikasi_leader';
    $canVerifyAkhir = $user->hasPermission('laporan.final_verify')
        && $laporan->status_laporan === 'menunggu_verifikasi_selesai'
        && $laporan->bisaDiverifikasiAkhirOleh($user);
    $bisaDialihkan = $bisaVerifikasi && $sedangDikerjakan && $laporan->id_teknisi_aktif
        && in_array((int) $laporan->id_line_produksi, $user->accessibleLeaderLineIds(), true);
    $bisaDiperbaiki = $laporan->status_laporan === 'ditolak_leader'
        && (int) $laporan->id_user === (int) $user->id_user
        && $user->hasPermission('laporan.history');
@endphp

<div class="lap">
    <x-laporan.kembali :url="$backUrl" :ke="$backLabel" />
    <x-laporan.hero :laporan="$laporan" />

    <div class="l-two">
        <div>
            @if($bisaDiperbaiki)
                <x-laporan.ditolak :laporan="$laporan" />
                <div class="l-actions l-perbaiki"><a class="l-btn dark" href="{{ route('laporan.edit', $laporan) }}"><x-ph name="pencil-simple" />Perbaiki laporan</a></div>
            @endif

            @if($canTake)
                @include('laporan.partials.ambil')
            @endif

            @if($canVerifyAwal || $canVerifyAkhir)
                @include('laporan.partials.verifikasi')
            @endif

            @if($canUpdatePerbaikan)
                @include('laporan.partials.perbaikan')
            @endif

            @if($bisaDialihkan)
                <section class="l-card">
                    <div class="l-head l-sebaris">
                        <div><h2>Dikerjakan {{ $laporan->teknisiAktif?->nama_user ?? 'Teknisi' }}</h2><p>{{ $laporan->teknisiBerhenti() ? 'Ia sudah tidak bertugas sebagai teknisi. Alihkan supaya perbaikannya berlanjut.' : 'Alihkan jika teknisi berhalangan melanjutkan.' }}</p></div>
                        <a @class(['l-btn', 'dark' => $laporan->teknisiBerhenti()]) href="{{ route('leader.laporan.handover.form', $laporan) }}"><x-ph name="user-switch" />Alihkan teknisi</a>
                    </div>
                </section>
            @endif

            <x-laporan.info :laporan="$laporan" />
        </div>

        <x-laporan.riwayat :laporan="$laporan" />
    </div>
</div>
@endsection
