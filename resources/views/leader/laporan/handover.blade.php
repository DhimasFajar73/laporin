@extends('layouts.app')

@section('title', 'Alihkan Teknisi')
@section('heading', 'Alihkan Teknisi')
@section('subheading', collect([$laporan->mesin?->nama_mesin, $laporan->line?->nama_line_produksi])->filter()->implode(', '))
@section('bare_content', '1')

@section('content')
@php $teknisiLama = $laporan->teknisiAktif?->nama_user ?? 'Teknisi tidak ditemukan'; @endphp

<div class="lap">
    <x-laporan.kembali :url="route('leader.laporan.handover.index')" ke="Pengalihan Teknisi" />

    <div class="l-two l-atas">
        <section class="l-card">
            <div class="l-head">
                <div><h2>Teknisi pengganti</h2><p>Semua teknisi aktif bisa dipilih, tidak harus dari line yang sama.</p></div>
            </div>

            @if($teknisi->isEmpty())
                <div class="l-empty"><b>Teknisi pengganti belum tersedia</b>Belum ada teknisi lain yang aktif dan memiliki izin perbaikan.</div>
            @else
                <form method="POST" action="{{ route('leader.laporan.handover', $laporan) }}" data-periksa="alihkan" data-lama="{{ $teknisiLama }}">
                    @csrf
                    <div class="l-swap">
                        <div><x-laporan.inisial :nama="$teknisiLama" /><span><small>Saat ini</small><b>{{ $teknisiLama }}</b></span></div>
                        <x-ph name="caret-right" />
                        <div><span class="l-av" data-inisial-baru aria-hidden="true">?</span><span><small>Pengganti</small><b data-nama-baru>Belum dipilih</b></span></div>
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="id_teknisi_baru">Pilih teknisi</label>
                        <select class="l-in" id="id_teknisi_baru" name="id_teknisi_baru" required aria-describedby="galat-id_teknisi_baru">
                            <option value="">Pilih teknisi</option>
                            @foreach($teknisi as $calon)
                                <option value="{{ $calon->id_user }}" data-inisial="{{ \App\Helpers\AvatarHelper::initials($calon->nama_user) }}" @selected((string) old('id_teknisi_baru') === (string) $calon->id_user)>{{ $calon->nama_user }}</option>
                            @endforeach
                        </select>
                        <x-laporan.galat untuk="id_teknisi_baru" />
                    </div>
                    <div class="l-field">
                        <label class="l-label" for="alasan">Alasan pengalihan</label>
                        <textarea class="l-in" id="alasan" name="alasan" rows="3" maxlength="1000" required placeholder="Contoh: teknisi berpindah shift" aria-describedby="galat-alasan">{{ old('alasan') }}</textarea>
                        <x-laporan.galat untuk="alasan" />
                    </div>
                    <div class="l-actions">
                        <a class="l-btn" href="{{ route('leader.laporan.handover.index') }}">Batal</a>
                        <button type="submit" class="l-btn dark">Alihkan teknisi</button>
                    </div>
                </form>
            @endif
        </section>

        <section class="l-card">
            <div class="l-head"><h2>Laporan</h2></div>
            <dl class="l-info">
                <div class="full"><dt>Kerusakan</dt><dd>{{ $laporan->deskripsi_kerusakan ?: '-' }}</dd></div>
                <div><dt>Tiket</dt><dd>{{ $laporan->nomor_tiket }}</dd></div>
                <div><dt>Pelapor</dt><dd>{{ $laporan->user?->nama_user ?? '-' }}</dd></div>
                <div class="full"><dt>Status</dt><dd><x-status-tag :badge="\App\Support\Formatter::statusLaporanBadge($laporan->status_laporan)" /></dd></div>
            </dl>
        </section>
    </div>
</div>
@endsection
