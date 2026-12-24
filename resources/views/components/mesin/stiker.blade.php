@props(['mesin' => null])
{{-- Stiker QR mesin. Tanpa $mesin: pratinjau saat menambah mesin, teksnya diisi resources/js/mesin.js. --}}
<div {{ $attributes->class('m-stiker') }}>
    <img src="{{ asset('images/Long.svg') }}" alt="LaporIN">
    @if($mesin?->qr_token)
        <div class="qr" data-qr="{{ $mesin->qr_url }}" role="img" aria-label="QR mesin {{ $mesin->kode_mesin }}"></div>
    @else
        <div class="qr nanti">{{ $mesin ? 'QR belum ada. Pilih Buat QR baru.' : 'QR muncul di sini setelah mesin disimpan' }}</div>
    @endif
    <b>{{ $mesin?->kode_mesin }}</b>
    <span>{{ $mesin?->nama_mesin }}</span>
    <small>{{ collect([$mesin?->line?->nama_line_produksi, $mesin?->line?->gedung?->nama_gedung])->filter()->join(', ') }}</small>
</div>
