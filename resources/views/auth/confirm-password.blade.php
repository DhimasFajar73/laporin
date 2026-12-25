@extends('layouts.guest')

@section('title', 'Konfirmasi Password - LaporIN')

@section('content')
<div class="min-h-screen flex flex-col lg:flex-row">

    <div class="hidden lg:flex lg:w-[45%] bg-slate-900 relative overflow-hidden flex-col justify-between p-8 xl:p-12">
        <div class="absolute top-0 right-0 w-72 xl:w-96 h-72 xl:h-96 bg-brand-400/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/2 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-72 xl:w-96 h-72 xl:h-96 bg-brand-400/10 rounded-full blur-3xl translate-y-1/2 -translate-x-1/2 pointer-events-none"></div>

        <div class="relative z-10">
            <a href="/" class="inline-flex items-center">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-9 xl:h-10 w-auto max-w-full object-contain">
            </a>
        </div>

        <div class="relative z-10 max-w-md">
            <h1 class="text-3xl xl:text-4xl font-bold text-white leading-tight mb-4 xl:mb-6">
                Area <span class="text-brand-300">Sensitif</span>
            </h1>
            <p class="text-slate-400 text-sm xl:text-base leading-relaxed">
                Anda akan mengakses fitur keamanan sistem. Konfirmasi password untuk melanjutkan.
            </p>
        </div>

        <div class="relative z-10 text-slate-500 text-xs">
            © {{ date('Y') }} LaporIN. All rights reserved.
        </div>
    </div>

    <div class="w-full lg:w-[55%] flex items-center justify-center p-5 sm:p-8 lg:p-12 bg-white flex-1">
        <div class="w-full max-w-md">

            <div class="lg:hidden flex items-center mb-8">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 sm:h-9 w-auto max-w-full object-contain brightness-0">
            </div>

            <div class="mb-6 sm:mb-8">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-600 mb-4">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                    Keamanan Tambahan
                </div>
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">
                    Konfirmasi Password
                </h2>
                <p class="text-sm sm:text-base text-slate-500">
                    Demi keamanan, konfirmasi password Anda sebelum melanjutkan.
                </p>
            </div>

            @if(session('warning'))
                <div class="mb-6 p-4 rounded-xl bg-amber-50 border border-amber-100 text-sm text-amber-700 flex items-start gap-3">
                    <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div>{{ session('warning') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-100 text-sm text-red-700 flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div class="space-y-1">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.confirm.post') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">
                        Password
                    </label>
                    <div class="relative">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none">
                            <i data-lucide="key-round" class="w-4 h-4"></i>
                        </div>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Masukkan password Anda"
                            autocomplete="current-password"
                            required
                            autofocus
                            class="w-full pl-11 pr-12 py-3 rounded-xl border border-slate-200 bg-slate-50/50
                                   text-slate-900 placeholder-slate-400 text-sm
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent
                                   focus:bg-white transition"
                        >
                        <button type="button"
                                onclick="togglePassword()"
                                class="absolute right-3 top-1/2 -translate-y-1/2 p-1.5 rounded-lg hover:bg-slate-100 transition">
                            <i data-lucide="eye" id="eye-icon" class="w-4 h-4 text-slate-400"></i>
                        </button>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-end">
                    <a href="{{ url()->previous() }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                        <i data-lucide="x" class="h-4 w-4"></i>
                        Batal
                    </a>
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                        <i data-lucide="shield-check" class="h-4 w-4"></i>
                        Konfirmasi
                    </button>
                </div>
            </form>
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
</script>

{{-- Ikon halaman ini masih Lucide; halaman masuk lainnya memakai Phosphor. --}}
<script src="https://unpkg.com/lucide@latest"></script>
<script>if (window.lucide) lucide.createIcons();</script>
@endsection
