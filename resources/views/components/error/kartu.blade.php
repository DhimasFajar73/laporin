@props(['kode', 'lampu', 'judul', 'dalam' => false, 'rupa' => null])
<section class="er" data-lampu="{{ $lampu }}">
    <div class="er-panel" role="img" aria-label="Kode {{ $kode }}">
        @if($dalam)<x-error.latar kecil />@endif
        <x-error.warna />
        <x-error.robot :kode="$kode" :rupa="$rupa ?? $kode" kelas="utama" />
        @if($kode === '429')<x-error.robot :kode="$kode" rupa="senang" kelas="selesai" />@endif
    </div>
    <div class="er-isi">
        <h1>{{ $judul }}</h1>
        <p>{{ $slot }}</p>
        {{ $catat ?? '' }}
        <div class="er-aksi">{{ $aksi }}</div>
    </div>
</section>
<script>{!! file_get_contents(resource_path('js/error.js')) !!}</script>
