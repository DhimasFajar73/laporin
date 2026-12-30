{{-- Panel tambah atau ubah satu shift. $shift null berarti shift baru. --}}
@php
    $kunci = $shift?->id_shift ?? 'baru';
    // Isian lama hanya untuk panel yang tadi dikirim.
    $dikirim = (string) old('_panel') === (string) $kunci;
    $isi = fn ($nama, $bawaan) => $dikirim ? old($nama, $bawaan) : $bawaan;
    $pilihan = ['#10b981', '#f59e0b', '#6366f1', '#0ea5e9', '#ec4899', '#8b5cf6', '#ef4444', '#64748b'];
    $terpakai = $shifts->map(fn ($s) => mb_strtolower((string) $s->warna))->all();
    $bawaan = $shift?->warnaTampil() ?? collect($pilihan)->first(fn ($w) => !in_array($w, $terpakai, true), $pilihan[0]);
    $warna = mb_strtolower($isi('warna', $bawaan));
    $sendiri = !in_array($warna, $pilihan, true);
    $aktif = (string) $isi('status_aktif', (int) ($shift?->status_aktif ?? true)) === '1';
    $bisaHapus = $shift && $grup->isEmpty() && !in_array($shift->id_shift, $terkunci, true);
    $langsung = $dikirim ? $errors->any() : (!$shift && !$errors->any() && request()->boolean('tambah'));
    $namaLain = $shifts->where('id_shift', '!=', $shift?->id_shift)->map(fn ($s) => mb_strtolower($s->nama_shift))->values();
    $galat = fn ($nama) => $dikirim ? $errors->first($nama) : '';
@endphp
<template id="panel-shift-{{ $kunci }}" data-judul="{{ $shift ? 'Ubah shift' : 'Tambah shift' }}" @if($langsung) data-langsung @endif>
    <div>
        <form method="POST" action="{{ $shift ? route('master.shifts.update', $shift) : route('master.shifts.store') }}" id="form-shift" data-periksa="shift" data-nama-lain="{{ $namaLain->toJson() }}" data-grup="{{ $grup->where('status_aktif', true)->implode('nama_jadwal', ', ') }}" novalidate>
            @csrf
            @if($shift) @method('PUT') @endif
            <input type="hidden" name="_panel" value="{{ $kunci }}">

            <div class="j-lihat" data-lihat-jam><div class="j-pita" aria-hidden="true"></div><p aria-live="polite"></p></div>

            <div class="l-field">
                <label class="l-label" for="nama_shift">Nama shift</label>
                <input class="l-in" name="nama_shift" id="nama_shift" maxlength="50" value="{{ $isi('nama_shift', $shift?->nama_shift) }}" placeholder="Contoh: Shift Pagi" autocomplete="off" aria-describedby="galat-nama_shift">
                <p class="l-err" id="galat-nama_shift" data-galat="nama_shift" role="alert">{{ $galat('nama_shift') }}</p>
            </div>
            <div class="l-fields">
                @foreach(['jam_mulai' => 'Jam mulai', 'jam_selesai' => 'Jam selesai'] as $nama => $label)
                    <div class="l-field">
                        <label class="l-label" for="{{ $nama }}">{{ $label }}</label>
                        <input class="l-in" type="time" name="{{ $nama }}" id="{{ $nama }}" value="{{ $isi($nama, substr((string) $shift?->{$nama}, 0, 5)) }}" aria-describedby="galat-{{ $nama }}">
                        <p class="l-err" id="galat-{{ $nama }}" data-galat="{{ $nama }}" role="alert">{{ $galat($nama) }}</p>
                    </div>
                @endforeach
            </div>
            <fieldset class="l-field">
                <legend class="l-label">Warna di jadwal</legend>
                <div class="j-warna">
                    @foreach($pilihan as $w)
                        <label style="--c:{{ $w }}"><input type="radio" name="warna" value="{{ $w }}" aria-label="Warna {{ $w }}" @checked($w === $warna)></label>
                    @endforeach
                    <div @class(['j-bebas', 'ada' => $sendiri]) style="--c:{{ $warna }}">
                        <input type="radio" name="warna" value="{{ $warna }}" @checked($sendiri) tabindex="-1" aria-hidden="true">
                        <input type="color" value="{{ $warna }}" data-warna-bebas aria-label="Pilih warna sendiri">
                        <i></i><span>{{ $sendiri ? mb_strtoupper($warna) : 'Pilih sendiri' }}</span>
                    </div>
                </div>
                <p class="l-err" data-galat="warna" role="alert">{{ $galat('warna') }}</p>
            </fieldset>
            <fieldset class="l-field">
                <legend class="l-label">Status</legend>
                <div class="u-sw">
                    <label class="l-opt" style="--c:#10b981"><input type="radio" name="status_aktif" value="1" @checked($aktif)><i></i><span><b>Aktif</b><small>Bisa dipilih di rotasi</small></span></label>
                    <label class="l-opt" style="--c:#64748b"><input type="radio" name="status_aktif" value="0" @checked(!$aktif)><i></i><span><b>Nonaktif</b><small>Disembunyikan dari pilihan</small></span></label>
                </div>
                <p class="l-err" data-galat="status_aktif" role="alert">{{ $galat('status_aktif') }}</p>
            </fieldset>

            @if($grup->isNotEmpty())
                <div class="u-kena"><x-ph name="info" /><span>Dipakai di <b>{{ $grup->implode('nama_jadwal', ', ') }}</b>. Jam baru langsung berlaku di grup itu. Shift ini tidak bisa dihapus selama masih dipakai.</span></div>
            @elseif($shift && !$bisaHapus)
                <div class="u-kena"><x-ph name="info" /><span>Shift ini sudah pernah dipakai, jadi tidak bisa dihapus. Pilih Nonaktif untuk menyembunyikannya.</span></div>
            @endif
        </form>
        @if($bisaHapus && $bolehHapus)
            <form method="POST" action="{{ route('master.shifts.destroy', $shift) }}" id="hapus-shift" data-periksa="hapus-shift" data-nama="{{ $shift->nama_shift }}">
                @csrf
                @method('DELETE')
            </form>
        @endif
    </div>
    <footer>
        @if($bisaHapus && $bolehHapus)
            <button type="submit" form="hapus-shift" class="l-btn">Hapus</button>
        @else
            <button type="button" class="l-btn" data-tutup>Batal</button>
        @endif
        <button type="submit" form="form-shift" class="l-btn dark">Simpan shift</button>
    </footer>
</template>
