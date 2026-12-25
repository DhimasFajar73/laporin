@props(['label', 'id' => 'form-sandi'])
{{-- Isian ganti password untuk popup di Profil dan halaman password sementara. Aturannya di js/akun.js. --}}
<form method="POST" action="{{ route('profile.password.update') }}" id="{{ $id }}" class="s-form" data-periksa="ganti-sandi">
    @csrf
    <div class="l-field">
        <label class="l-label" for="password_lama">{{ $label }}</label>
        <div class="u-ik u-mata">
            <x-ph name="lock-key" />
            <input class="l-in" type="password" name="password_lama" id="password_lama" autocomplete="current-password" required aria-describedby="galat-password_lama" @error('password_lama') aria-invalid="true" autofocus @enderror>
            <button type="button" data-lihat-sandi aria-pressed="false" aria-label="Tampilkan password"><x-ph name="eye" /><x-ph name="eye-slash" /></button>
        </div>
        <x-laporan.galat untuk="password_lama" />
    </div>
    <x-user.sandi nama="password" label="Password baru" />
    {{ $slot }}
</form>
