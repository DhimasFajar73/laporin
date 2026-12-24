{{--
    Formulir laporan untuk create dan edit. Di layar <1024px tampil sebagai tiga
    langkah. Pemilih mesin, langkah, berkas, dan draf diatur resources/js/laporan.js;
    tanpa skrip, <select> mesin dan input berkas biasa tetap bisa dipakai.
--}}
@php
    use App\Support\Formatter;

    $qrMesin = $mesinTerpilih ?? null;
    $selectedMesin = (string) old('id_mesin', $laporan?->id_mesin ?? $qrMesin?->id_mesin ?? '');
    $activeMachineIds = array_map('intval', $activeMachineIds ?? []);
    $lineById = $lines->keyBy('id_line_produksi');
    $existingLampiran = $laporan?->lampiran ?? collect();
    $removedLampiran = array_map('intval', (array) old('lampiran_hapus', []));
    $galatLampiran = collect(['lampiran', 'lampiran_hapus', 'lampiran.*', 'lampiran_hapus.*'])->map(fn ($k) => $errors->first($k))->filter()->implode(' ');
    $langkahAwal = match (true) {
        $errors->has('id_mesin') => 1,
        $errors->hasAny(['tingkat_urgensi', 'deskripsi_kerusakan', 'produk']) => 2,
        $galatLampiran !== '' => 3,
        default => 1,
    };
    $labelKirim = $laporan ? 'Kirim ulang laporan' : 'Kirim laporan';
@endphp

<form method="POST" action="{{ $laporan ? route('laporan.update', $laporan) : route('laporan.store') }}" enctype="multipart/form-data"
      class="l-form" data-periksa="laporan" data-batal="{{ route('laporan.index') }}"
      @unless($laporan) data-draf="laporin:draf-laporan:{{ auth()->id() }}" @endunless
      @if($errors->any()) data-ada-galat @endif
      @if($qrMesin) data-dari-qr @endif>
    <script>document.currentScript.parentElement.dataset.step = '{{ $langkahAwal }}';</script>
    @csrf
    @if($laporan) @method('PUT') @endif

    <div class="l-wiz">
        <div><b data-langkah-judul></b><span data-langkah-ke></span></div>
        <ol><li></li><li></li><li></li></ol>
    </div>

    <div class="l-two l-atas">
        <div>
            <section class="l-card l-step s1">
                <div class="l-head"><div><h2>Mesin yang rusak</h2><p>Satu laporan untuk satu mesin.</p></div></div>
                <div class="l-mesin" data-pilih-mesin></div>
                <div class="l-mesin-asli">
                    <label class="l-label" for="id_mesin">Mesin</label>
                    <select class="l-in" name="id_mesin" id="id_mesin" required>
                        <option value="">Pilih mesin</option>
                        @foreach($mesin as $m)
                            @php
                                $aktif = in_array((int) $m->id_mesin, $activeMachineIds, true);
                                $line = $lineById->get($m->id_line_produksi);
                                $kode = Formatter::kodeMesin($m->kode_mesin, $m->id_line_produksi);
                            @endphp
                            <option value="{{ $m->id_mesin }}" data-kode="{{ $m->kode_mesin }}" data-nama="{{ $m->nama_mesin }}"
                                    data-awalan="{{ $kode['label'] }}" data-nada="{{ $kode['nada'] }}"
                                    data-line="{{ $line?->nama_line_produksi }}" data-gedung="{{ $line?->gedung?->nama_gedung }}"
                                    @disabled($aktif) @selected($selectedMesin === (string) $m->id_mesin)>{{ $m->kode_mesin }} - {{ $m->nama_mesin }}@if($aktif) (Masih ada laporan aktif)@endif</option>
                        @endforeach
                    </select>
                </div>
                <x-laporan.galat untuk="id_mesin" />
            </section>

            <section class="l-card l-step s2">
                <div class="l-head"><h2>Kerusakan</h2></div>
                <x-laporan.opsi-urgensi :nilai="old('tingkat_urgensi', $laporan?->tingkat_urgensi ?? 'sedang')" />

                <div class="l-field">
                    <label class="l-label" for="deskripsi_kerusakan">Deskripsi kerusakan</label>
                    <textarea class="l-in" id="deskripsi_kerusakan" name="deskripsi_kerusakan" rows="5" required minlength="10" maxlength="2000"
                              placeholder="Apa yang terjadi, sejak kapan, dan di bagian mana?" aria-describedby="galat-deskripsi_kerusakan">{{ old('deskripsi_kerusakan', $laporan?->deskripsi_kerusakan) }}</textarea>
                    <div class="l-under"><span>Minimal 10 karakter</span><span data-hitung></span></div>
                    <x-laporan.galat untuk="deskripsi_kerusakan" />
                </div>

                <div class="l-field">
                    <label class="l-label" for="produk">Produk yang sedang diproduksi <span>(opsional)</span></label>
                    <input class="l-in" type="text" id="produk" name="produk" maxlength="150" value="{{ old('produk', $laporan?->produk) }}" placeholder="Contoh: Botol PET 600 ml">
                    <x-laporan.galat untuk="produk" />
                </div>
            </section>

            <section class="l-card l-step s3">
                <div class="l-head"><div><h2>Foto atau dokumen</h2><p>Opsional, membantu Leader dan Teknisi memahami masalahnya.</p></div></div>

                @if($existingLampiran->isNotEmpty())
                    <p class="l-label">Lampiran Tersimpan</p>
                    <div class="l-files l-tersimpan">
                        @foreach($existingLampiran as $lampiran)
                            <div class="l-file">
                                <x-laporan.ikon-lampiran :laporan="$laporan" :lampiran="$lampiran" />
                                <span>
                                    <b>{{ basename($lampiran->file_path) }}</b>
                                    <small class="simpan"><a href="{{ route('laporan.lampiran', [$laporan, $lampiran]) }}" target="_blank" rel="noopener">Lihat berkas</a></small>
                                    <small class="hapus">Dihapus saat dikirim</small>
                                </span>
                                <label class="l-x" title="Hapus lampiran">
                                    <input class="sr-only" type="checkbox" name="lampiran_hapus[]" value="{{ $lampiran->id_lampiran }}" @checked(in_array((int) $lampiran->id_lampiran, $removedLampiran, true))
                                           aria-label="Hapus {{ basename($lampiran->file_path) }}">
                                    <x-ph name="trash" />
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif

                <label class="l-drop">
                    <span class="d-ic green"><x-ph name="upload-simple" weight="duotone" /></span>
                    <span><b>Pilih atau seret berkas ke sini</b><small>JPG, PNG, WEBP, atau PDF. Paling banyak 10 berkas, 5 MB per berkas.</small></span>
                    <input type="file" id="lampiran" name="lampiran[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">
                </label>
                <div class="l-files" data-berkas></div>
                <p class="l-err" id="galat-lampiran" data-galat="lampiran" role="alert">{{ $galatLampiran }}</p>
            </section>
        </div>

        <aside class="l-card l-aside l-step s3">
            <div class="l-head"><h2>Ringkasan</h2></div>
            <ul class="l-sum" data-ringkasan></ul>
            <div class="l-stack l-desk">
                <button type="submit" class="l-btn dark">{{ $labelKirim }}</button>
                <a class="l-btn" href="{{ route('laporan.index') }}">Batal</a>
            </div>
        </aside>
    </div>

    <div class="l-wizbar">
        <button type="button" class="l-btn" data-langkah-mundur>Batal</button>
        <button type="button" class="l-btn dark" data-langkah-maju>Lanjut</button>
        <button type="submit" class="l-btn dark" data-langkah-kirim hidden>{{ $laporan ? 'Kirim ulang' : 'Kirim laporan' }}</button>
    </div>
</form>

{{-- Ikon untuk elemen yang dibuat skrip. --}}
<template id="ikon-laporan">
    @foreach(['magnifying-glass' => 'regular', 'caret-right' => 'regular', 'check' => 'regular', 'check-circle' => 'fill', 'trash' => 'regular', 'file-pdf' => 'duotone', 'clock-counter-clockwise' => 'regular'] as $ikon => $tebal)
        <x-ph :name="$ikon" :weight="$tebal" data-ikon="{{ $ikon }}" />
    @endforeach
</template>
