@props(['laporan'])
@php
    $penolakan = $laporan->verifikasi
        ->where('jenis_verifikasi', 'verifikasi_awal')
        ->where('hasil_verifikasi', 'ditolak')
        ->sortByDesc('id_verifikasi')
        ->first();
@endphp
@if($penolakan)
    <div class="l-note">
        <x-ph name="warning" weight="fill" />
        <div><b>Ditolak {{ $penolakan->leader?->nama_user ?? 'Leader' }}</b><p>{{ $penolakan->catatan_verifikasi ?: 'Tidak ada catatan.' }}</p></div>
    </div>
@endif
