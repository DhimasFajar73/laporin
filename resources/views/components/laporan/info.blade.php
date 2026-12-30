@props(['laporan'])

<section class="l-card">
    <div class="l-head"><h2>Informasi laporan</h2></div>
    <dl class="l-info">
        <div class="full"><dt>Deskripsi kerusakan</dt><dd>{{ $laporan->deskripsi_kerusakan ?: '-' }}</dd></div>
        <div><dt>Mesin</dt><dd>{{ $laporan->mesin?->nama_mesin ?? '-' }}@if($laporan->mesin?->kode_mesin) ({{ $laporan->mesin->kode_mesin }})@endif</dd></div>
        <div><dt>Line dan gedung</dt><dd>{{ collect([$laporan->line?->nama_line_produksi, $laporan->line?->gedung?->nama_gedung])->filter()->implode(', ') ?: '-' }}</dd></div>
        <div><dt>Produk</dt><dd>{{ $laporan->produk ?: '-' }}</dd></div>
        <div><dt>Pelapor</dt><dd>{{ $laporan->user?->nama_user ?? '-' }}</dd></div>
        <div><dt>Dilaporkan</dt><dd>{{ \App\Support\Formatter::tanggal($laporan->tanggal_lapor) }}</dd></div>
        @if($laporan->teknisiAktif)
            <div><dt>Teknisi</dt><dd>{{ $laporan->teknisiAktif->nama_user }}</dd></div>
        @endif
    </dl>
</section>

<section class="l-card">
    <div class="l-head"><h2>Lampiran</h2></div>
    @if($laporan->lampiran->isEmpty())
        <p class="l-help">Pelapor tidak menyertakan lampiran.</p>
    @else
        <div class="l-files">
            @foreach($laporan->lampiran as $lampiran)
                <a class="l-file" href="{{ route('laporan.lampiran', [$laporan, $lampiran]) }}" target="_blank" rel="noopener">
                    <x-laporan.ikon-lampiran :laporan="$laporan" :lampiran="$lampiran" />
                    <span><b>{{ basename($lampiran->file_path) }}</b><small>Buka berkas</small></span>
                </a>
            @endforeach
        </div>
    @endif
</section>
