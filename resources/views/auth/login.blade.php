@extends('layouts.guest')

@section('title', 'Login - LaporIN')

@section('content')
<div class="min-h-screen flex flex-col lg:flex-row">

    @include('auth.partials.branding')

    {{-- PANEL KANAN: FORM LOGIN --}}
    <div class="w-full lg:w-[55%] flex items-center justify-center p-5 sm:p-8 lg:p-12 bg-white flex-1">
        <div class="w-full max-w-md">

            <div class="lg:hidden flex items-center mb-8">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 sm:h-9 w-auto max-w-full object-contain brightness-0">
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
                    <a href="{{ route('password.forgot') }}" class="ml-auto text-sm font-semibold text-slate-700 hover:text-slate-900 hover:underline">Lupa password?</a>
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