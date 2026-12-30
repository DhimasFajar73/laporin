@props(['verifikasi'])
@php $setuju = $verifikasi->hasil_verifikasi === 'disetujui'; @endphp
<span class="l-hasil {{ $setuju ? 'ya' : 'tidak' }}">{{ $setuju ? 'Disetujui' : 'Ditolak' }}</span>
