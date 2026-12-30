{{-- Isi panel "Tempatkan / Pindahkan line", dibuka oleh resources/js/users.js. --}}
@php
    $idKini = $kini->pluck('id_line_produksi')->map(fn ($id) => (int) $id);
    $mulai = $kini->isEmpty() && $penempatan->isEmpty() && $user->tanggal_join ? $user->tanggal_join : today();
    $riwayat = $penempatan
        ->filter(fn ($p) => App\Support\Penempatan::keadaan($p) !== 'batal')
        ->map(fn ($p) => [
            'line' => $p->line?->nama_line_produksi ?? '-',
            'mulai' => $p->tanggal_bergabung?->toDateString(),
            'akhir' => $p->tanggal_berakhir?->toDateString(),
        ])->values();
    $gagal = $errors->hasAny(['id_line_produksi', 'tanggal_bergabung', 'tanggal_berakhir', 'penempatan']);
@endphp
<template id="panel-tempat" data-judul="{{ $kini->isEmpty() ? 'Tempatkan di line' : 'Pindahkan line' }}" @if($gagal) data-langsung @endif>
    <form method="POST" action="{{ route('master.users.penempatan.store', $user) }}" id="form-tempat" data-periksa="tempat" data-riwayat="{{ $riwayat->toJson() }}" novalidate>
        @csrf
        <p class="u-ket u-siapa">{{ $user->nama_user }}, {{ $user->role?->nama_role }}</p>

        <div class="u-lines">
            @forelse($lines->groupBy(fn ($line) => $line->gedung?->nama_gedung ?? 'Tanpa gedung')->sortKeys() as $gedung => $isi)
                <h3>{{ $gedung }}</h3>
                <div>
                    @foreach($isi as $line)
                        @php $sekarang = $idKini->contains($line->id_line_produksi); @endphp
                        <label class="l-opt" style="--c:#84cc16">
                            <input type="radio" name="id_line_produksi" value="{{ $line->id_line_produksi }}" data-line="{{ $line->nama_line_produksi }}" data-gedung="{{ $gedung }}" @disabled($sekarang) @checked(!$sekarang && (string) old('id_line_produksi') === (string) $line->id_line_produksi)>
                            <span><b>{{ $line->nama_line_produksi }}</b><small>{{ $sekarang ? 'Line sekarang' : ($jumlahPerLine[$line->id_line_produksi] ?? 0) . ' orang' }}</small></span>
                        </label>
                    @endforeach
                </div>
            @empty
                <div class="l-empty"><b>Belum ada line produksi</b>Tambahkan line dulu lewat menu Line Produksi.</div>
            @endforelse
        </div>
        <x-laporan.galat untuk="id_line_produksi" />

        <div class="l-fields">
            <div class="l-field">
                <label class="l-label" for="tanggal_bergabung">Mulai</label>
                <input class="l-in" type="date" name="tanggal_bergabung" id="tanggal_bergabung" value="{{ old('tanggal_bergabung', $mulai->format('Y-m-d')) }}">
                <x-laporan.galat untuk="tanggal_bergabung" />
            </div>
            <div class="l-field">
                <label class="l-label" for="tanggal_berakhir">Berakhir <span>(boleh kosong)</span></label>
                <input class="l-in" type="date" name="tanggal_berakhir" id="tanggal_berakhir" value="{{ old('tanggal_berakhir', $user->tanggal_berakhir_join?->format('Y-m-d')) }}">
                <x-laporan.galat untuk="tanggal_berakhir" />
            </div>
        </div>
        <x-laporan.galat untuk="penempatan" />
        <div class="u-kena" data-akibat hidden aria-live="polite"><x-ph name="swap" /><span></span></div>
    </form>
    <footer>
        <button type="button" class="l-btn" data-tutup>Batal</button>
        <button type="submit" form="form-tempat" class="l-btn dark">{{ $kini->isEmpty() ? 'Tempatkan' : 'Pindahkan' }}</button>
    </footer>
</template>
