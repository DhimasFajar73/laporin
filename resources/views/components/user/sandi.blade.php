@props(['nama', 'label'])
{{-- Password dengan bar syarat dan pengulangannya. Syaratnya sama dengan App\Rules\StrongPassword; perilaku di js/users.js. --}}
<div class="l-field">
    <label class="l-label" for="{{ $nama }}">{{ $label }}</label>
    <div class="u-ik u-mata">
        <x-ph name="lock-key" />
        <input class="l-in" type="password" name="{{ $nama }}" id="{{ $nama }}" maxlength="72" autocomplete="new-password" required aria-describedby="galat-{{ $nama }}" @error($nama) aria-invalid="true" @enderror>
        <button type="button" data-lihat-sandi aria-pressed="false" aria-label="Tampilkan password"><x-ph name="eye" /><x-ph name="eye-slash" /></button>
    </div>
    <div class="u-bar" data-n="0"><span><i></i></span><small aria-live="polite">Belum diisi</small></div>
    <ul class="u-syarat" data-password-requirements="{{ $nama }}">
        <li data-rule="length"><x-ph name="check" />Minimal 8 karakter</li>
        <li data-rule="upper"><x-ph name="check" />Huruf besar</li>
        <li data-rule="lower"><x-ph name="check" />Huruf kecil</li>
        <li data-rule="number"><x-ph name="check" />Angka</li>
    </ul>
    <x-laporan.galat :untuk="$nama" />
</div>
<div class="l-field">
    <label class="l-label" for="{{ $nama }}_confirmation">Ulangi password</label>
    <div class="u-ik">
        <x-ph name="lock-key" />
        <input class="l-in" type="password" name="{{ $nama }}_confirmation" id="{{ $nama }}_confirmation" maxlength="72" autocomplete="new-password" required aria-describedby="galat-{{ $nama }}_confirmation">
    </div>
    <x-laporan.galat :untuk="$nama . '_confirmation'" />
</div>
