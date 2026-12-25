@php use App\Http\Middleware\RequirePassword; @endphp
{{-- Popup password untuk tindakan berisiko, dijalankan resources/js/sandi.js. Pasang di halaman yang formnya dijaga middleware password.confirm. --}}
<template id="konfirmasi-sandi" data-url="{{ route('password.confirm') }}" data-sisa="{{ RequirePassword::sisa() }}" @if(session('sandi_diminta')) data-wajib @endif>
    <dialog class="l-dialog s-dialog" aria-labelledby="judul-sandi">
        <form class="lap" novalidate>
            <span class="s-ikon"><x-ph name="shield-check" weight="duotone" /></span>
            <h2 id="judul-sandi"></h2>
            <p data-akibat></p>
            <label class="l-label" for="sandi-saya">Password Anda <span class="s-nama">({{ auth()->user()->nama_user }})</span></label>
            {{-- autocomplete new-password: browser tidak mengisi password tersimpan, supaya orang lain tidak tinggal menekan tombol. --}}
            <div class="u-ik u-mata">
                <x-ph name="lock-key" />
                <input class="l-in" type="password" id="sandi-saya" maxlength="72" autocomplete="new-password" aria-describedby="galat-sandi-saya ket-sandi-saya">
                <button type="button" data-lihat-sandi aria-pressed="false" aria-label="Tampilkan password"><x-ph name="eye" /><x-ph name="eye-slash" /></button>
            </div>
            <p class="l-err" id="galat-sandi-saya" role="alert"></p>
            <p class="s-ket" id="ket-sandi-saya">Setelah ini tidak ditanya lagi selama {{ intdiv(RequirePassword::BERLAKU, 60) }} menit.</p>
            <div class="s-aksi"><button type="button" class="l-btn" data-batal>Batal</button><button type="submit" class="l-btn"></button></div>
        </form>
    </dialog>
</template>
