@props(['atur'])
{{-- Halaman import mesin, user, dan hasil produksi, dijalankan resources/js/impor.js. --}}
<x-laporan.ikon-skrip :ikon="array_fill_keys(['upload-simple', 'download-simple', 'copy', 'check', 'trash', 'arrow-counter-clockwise', 'check-circle', 'printer'], 'regular') + ['file-xls' => 'duotone']" />
<div id="impor" class="i-impor" data-atur="{{ json_encode($atur) }}"></div>
