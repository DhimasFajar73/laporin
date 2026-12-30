@extends('layouts.guest')

@section('title', 'Login - LaporIN')

@section('content')
@php
    // Sisa waktu dari percobaan terakhir (session) atau dari pemeriksaan saat halaman dibuka.
    $kunci = max(0, (int) session('lockout_seconds', $lockoutSeconds ?? 0));
@endphp
<x-masuk rupa="login" kata="Selamat bekerja." isi="Lihat kondisi mesin di line Anda sebelum shift dimulai.">
    <h1>Masuk ke LaporIN</h1>
    <p class="mk-ket">Pakai NIK dan password Anda.</p>

    @if($kunci > 0)
        <x-masuk.kabar warna="merah" ikon="clock" judul="Terlalu banyak percobaan" data-kabar-kunci>
            Tunggu sampai waktunya habis.
            <div class="mk-sisa"><i></i></div>
        </x-masuk.kabar>
    @elseif($errors->any())
        <x-masuk.kabar warna="merah" ikon="warning-circle" :judul="$errors->first()">
            @if($errors->first('nik') === 'NIK atau password salah.') Periksa lagi, atau minta password baru lewat Lupa password. @endif
        </x-masuk.kabar>
    @endif
    @if(session('success'))
        <x-masuk.kabar warna="hijau" ikon="check-circle" :judul="session('success')" />
    @endif
    @if(session('warning'))
        <x-masuk.kabar warna="kuning" ikon="warning-circle" :judul="session('warning')" />
    @endif

<<<<<<< HEAD
        <div class="relative z-10">
            <a href="/" class="inline-flex items-center">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-9 xl:h-10 w-auto max-w-full object-contain">
            </a>
        </div>

        <div class="relative z-10 max-w-md">
            <h1 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-4 xl:mb-6">
                Sistem Monitoring &amp;
                <span class="text-brand-300">Pelaporan Kerusakan</span>
                Infrastruktur Industri
            </h1>
            <p class="text-slate-400 text-sm xl:text-base leading-relaxed mb-8 xl:mb-10">
                Laporkan kerusakan infrastruktur dengan cepat, akurat, dan terintegrasi dalam satu platform.
            </p>

            <div class="space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Pelaporan real-time</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Monitoring terpusat</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-brand-300/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check" class="w-4 h-4 text-brand-300"></i>
                    </div>
                    <span class="text-slate-300 text-sm">Data aman &amp; terpercaya</span>
                </div>
=======
    <form method="POST" action="{{ route('login.store') }}" data-periksa="login" data-gagal="Belum masuk" @if($kunci > 0) data-kunci="{{ $kunci }}" @endif>
        @csrf
        <x-masuk.nik :mati="$kunci > 0" :fokus="!old('nik')" />
        <div class="l-field">
            <label class="l-label" for="password">Password</label>
            <div class="u-ik u-mata">
                <x-ph name="lock-key" />
                <input class="l-in" type="password" name="password" id="password" placeholder="Masukkan password" autocomplete="current-password" required aria-describedby="galat-password" @disabled($kunci > 0) @if(old('nik') && $kunci === 0) autofocus @endif>
                <button type="button" data-lihat-sandi aria-pressed="false" aria-label="Tampilkan password" @disabled($kunci > 0)><x-ph name="eye" /><x-ph name="eye-slash" /></button>
>>>>>>> redesign-dashboard
            </div>
            <p class="mk-caps" data-caps role="status" hidden><x-ph name="arrow-fat-line-up" />Caps Lock menyala</p>
            <p class="l-err" id="galat-password" data-galat="password" role="alert"></p>
        </div>
        <div class="mk-sebaris">
            <label class="mk-ingat"><input type="checkbox" name="remember" value="1" @disabled($kunci > 0)>Ingat saya</label>
            <a class="mk-taut" href="{{ route('password.forgot') }}">Lupa password?</a>
        </div>
<<<<<<< HEAD
    </div>

    {{-- PANEL KANAN: FORM LOGIN --}}
    <div class="w-full lg:w-[55%] flex items-center justify-center p-5 sm:p-8 lg:p-12 bg-white flex-1">
        <div class="w-full max-w-md">

            <div class="lg:hidden flex items-center mb-8">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 sm:h-9 w-auto max-w-full object-contain">
            </div>

            <div class="mb-6 sm:mb-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">Selamat Datang</h2>
                <p class="text-sm sm:text-base text-slate-500">Masuk menggunakan NIK dan password.</p>
            </div>

            @php
                // Ambil sisa waktu dari session POST atau dari Controller GET
                $lockout = session('lockout_seconds', $lockoutSeconds ?? 0);
                $isLocked = $lockout > 0;
            @endphp

            {{-- ERROR RATE LIMIT (DENGAN TIMER) --}}
            @if($isLocked)
                <div id="lockout-alert" class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div>
                        <span class="font-semibold">Terlalu banyak percobaan login.</span>
                        Coba lagi dalam <span id="countdown" class="font-bold tabular-nums text-red-800">{{ $lockout }}</span> detik.
                    </div>
                </div>
            @elseif($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div class="space-y-1">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- SUCCESS --}}
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-100 text-sm text-green-700 flex items-start gap-3">
                    <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            {{-- WARNING --}}
            @if(session('warning'))
                <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-700 flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif

            {{-- FORM LOGIN --}}
            <form method="POST" action="{{ route('login.store') }}" class="space-y-5" id="login-form">
                @csrf

                {{-- NIK --}}
                <div>
                    <label for="nik" class="block text-sm font-semibold text-slate-700 mb-2">NIK</label>
                    <div class="relative">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <i data-lucide="id-card" class="w-4 h-4"></i>
                        </div>
                        <input
                            type="text"
                            name="nik"
                            id="nik"
                            value="{{ old('nik') }}"
                            maxlength="20"
                            placeholder="Contoh: EPE01"
                            autocomplete="username"
                            required
                            {{ $isLocked ? 'disabled' : 'autofocus' }}
                            style="text-transform:uppercase;"
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50
                                   text-slate-900 placeholder-slate-400 text-sm uppercase
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent
                                   focus:bg-white transition
                                   disabled:cursor-not-allowed disabled:opacity-60 disabled:bg-slate-100"
                        >
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Masukkan NIK Anda. Contoh: EPE01.</p>
                </div>

                {{-- PASSWORD --}}
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">Password</label>
                    <div class="relative">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <i data-lucide="lock" class="w-4 h-4"></i>
                        </div>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Masukkan password"
                            autocomplete="current-password"
                            required
                            {{ $isLocked ? 'disabled' : '' }}
                            class="w-full pl-11 pr-12 py-3 rounded-xl border border-slate-200 bg-slate-50/50
                                   text-slate-900 placeholder-slate-400 text-sm
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent
                                   focus:bg-white transition
                                   disabled:cursor-not-allowed disabled:opacity-60 disabled:bg-slate-100"
                        >
                        <button type="button"
                                onclick="togglePassword()"
                                {{ $isLocked ? 'disabled' : '' }}
                                class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-lg hover:bg-slate-100 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            <i data-lucide="eye" id="eye-icon" class="w-4 h-4 text-slate-400"></i>
                        </button>
                    </div>
                </div>

                {{-- REMEMBER --}}
                <div class="flex items-center">
                    <input
                        type="checkbox"
                        name="remember"
                        id="remember"
                        value="1"
                        {{ $isLocked ? 'disabled' : '' }}
                        class="w-4 h-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 focus:ring-offset-0 cursor-pointer disabled:cursor-not-allowed disabled:opacity-60"
                    >
                    <label for="remember" class="ml-2 text-sm text-slate-600 cursor-pointer select-none">Ingat saya</label>
                </div>

                {{-- TOMBOL LOGIN --}}
                <button
                    type="submit"
                    id="submit-btn"
                    {{ $isLocked ? 'disabled' : '' }}
                    class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3.5 rounded-xl
                           transition shadow-sm hover:shadow-md flex items-center justify-center gap-2 group
                           disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-slate-900 disabled:hover:shadow-sm"
                >
                    <span id="submit-text">{{ $isLocked ? "Tunggu {$lockout} detik..." : 'Masuk ke Sistem' }}</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100">
                <p class="text-xs text-center text-slate-400">Belum punya akun? Hubungi administrator sistem.</p>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const input = document.getElementById('password');
        const icon = document.getElementById('eye-icon');
        if (input.type === 'password') {
            input.type = 'text';
            icon.setAttribute('data-lucide', 'eye-off');
        } else {
            input.type = 'password';
            icon.setAttribute('data-lucide', 'eye');
        }
        if (window.lucide) lucide.createIcons();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const nik = document.getElementById('nik');
        if (nik) {
            nik.addEventListener('input', function () {
                this.value = this.value.toUpperCase().replace(/\s/g, '');
            });
        }

        // ==========================================
        // COUNTDOWN TIMER (Realtime)
        // ==========================================
        const countdownEl = document.getElementById('countdown');
        const lockoutAlert = document.getElementById('lockout-alert');
        const form = document.getElementById('login-form');
        const submitBtn = document.getElementById('submit-btn');
        const submitText = document.getElementById('submit-text');

        if (countdownEl) {
            let seconds = parseInt(countdownEl.textContent, 10) || 0;

            function unlockForm() {
                if (lockoutAlert) lockoutAlert.remove();

                form.querySelectorAll('input, button').forEach(el => {
                    el.disabled = false;
                });

                if (submitText) submitText.textContent = 'Masuk ke Sistem';

                const nikInput = document.getElementById('nik');
                if (nikInput) nikInput.focus();
            }

            const timer = setInterval(function () {
                seconds--;

                if (seconds <= 0) {
                    clearInterval(timer);
                    unlockForm();
                    return;
                }

                countdownEl.textContent = seconds;

                if (submitText) {
                    submitText.textContent = `Tunggu ${seconds} detik...`;
                }
            }, 1000);

            if (submitText) {
                submitText.textContent = `Tunggu ${seconds} detik...`;
            }
        }
    });
</script>
@endsection
=======
        <button type="submit" class="l-btn dark mk-kirim" data-proses="Memeriksa" @disabled($kunci > 0)>{{ $kunci > 0 ? "Coba lagi dalam {$kunci} detik" : 'Masuk' }}</button>
    </form>
    <p class="mk-kaki">Belum punya akun? Hubungi Data Entry.</p>
</x-masuk>
@endsection
>>>>>>> redesign-dashboard
