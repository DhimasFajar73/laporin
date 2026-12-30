@props(['user' => null])
{{-- Tanggal masuk dan keluar, status akun, dan alasan nonaktif. $user kosong saat menambah. --}}
@php
    $sendiri = $user && \App\Support\AturanUser::akunSendiri($user);
    $aktif = $sendiri || (string) old('status_aktif', $user ? (int) $user->status_aktif : 1) === '1';
@endphp

<div class="l-fields">
    <div class="l-field">
        <label class="l-label" for="tanggal_join">Tanggal masuk</label>
        <div class="u-ik">
            <x-ph name="calendar-dots" />
            <input class="l-in" type="date" name="tanggal_join" id="tanggal_join" value="{{ old('tanggal_join', $user?->tanggal_join?->format('Y-m-d')) }}" aria-describedby="galat-tanggal_join" @error('tanggal_join') aria-invalid="true" @enderror>
        </div>
        <x-laporan.galat untuk="tanggal_join" />
    </div>
    <div class="l-field">
        <label class="l-label" for="tanggal_berakhir_join">Tanggal keluar <span>(boleh kosong)</span></label>
        <div class="u-ik">
            <x-ph name="calendar-x" />
            <input class="l-in" type="date" name="tanggal_berakhir_join" id="tanggal_berakhir_join" value="{{ old('tanggal_berakhir_join', $user?->tanggal_berakhir_join?->format('Y-m-d')) }}" aria-describedby="galat-tanggal_berakhir_join" @error('tanggal_berakhir_join') aria-invalid="true" @enderror>
        </div>
        <x-laporan.galat untuk="tanggal_berakhir_join" />
    </div>
</div>

<fieldset class="l-field">
    <legend class="l-label">Status akun</legend>
    <div class="u-sw">
        <label class="l-opt" style="--c:#10b981">
            <input type="radio" name="status_aktif" value="1" @checked($aktif)><i></i>
            <span><b>Aktif</b><small>Bisa login</small></span>
        </label>
        <label class="l-opt" style="--c:#64748b">
            <input type="radio" name="status_aktif" value="0" @checked(!$aktif) @disabled($sendiri)><i></i>
            <span><b>Nonaktif</b><small>Tidak bisa login</small></span>
        </label>
    </div>
    @if($sendiri)<p class="l-help">{{ \App\Support\AturanUser::NONAKTIF_SENDIRI }}</p>@endif
    <x-laporan.galat untuk="status_aktif" />
</fieldset>

<div class="l-field" data-saat-nonaktif @if($aktif) hidden @endif>
    <label class="l-label" for="alasan_nonaktif">Alasan nonaktif</label>
    <textarea class="l-in" name="alasan_nonaktif" id="alasan_nonaktif" rows="3" maxlength="500" placeholder="Contoh: kontrak berakhir" aria-describedby="galat-alasan_nonaktif" @error('alasan_nonaktif') aria-invalid="true" @enderror>{{ old('alasan_nonaktif', $user?->alasan_nonaktif) }}</textarea>
    <x-laporan.galat untuk="alasan_nonaktif" />
    @if($user?->status_aktif)
        <div class="u-kena awas"><x-ph name="warning" /><span><b>User ini akan dikeluarkan dari line dan jadwal shift.</b> Riwayat penempatannya tetap tersimpan.</span></div>
    @endif
</div>
