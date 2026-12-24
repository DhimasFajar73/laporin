@extends('layouts.guest')

@section('title', 'Lupa Password - LaporIN')

@section('content')
<div class="min-h-screen flex flex-col lg:flex-row">

    @include('auth.partials.branding')

    {{-- PANEL KANAN: FORM LUPA PASSWORD --}}
    <div class="w-full lg:w-[55%] flex items-center justify-center p-5 sm:p-8 lg:p-12 bg-white flex-1">
        <div class="w-full max-w-md">

            <div class="lg:hidden flex items-center mb-8">
                <img src="{{ asset('images/Long.svg') }}" alt="LaporIN" class="h-8 sm:h-9 w-auto max-w-full object-contain brightness-0">
            </div>

            <div class="mb-6 sm:mb-8">
                <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 mb-2">Lupa Password</h2>
                <p class="text-sm sm:text-base text-slate-500">Masukkan NIK Anda. Data Entry akan membantu membuat password sementara.</p>
            </div>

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

            {{-- SUCCESS --}}
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-100 text-sm text-green-700 flex items-start gap-3">
                    <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            <form method="POST" action="{{ route('password.forgot.store') }}" class="space-y-5">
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
                            autofocus
                            style="text-transform:uppercase;"
                            class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50
                                   text-slate-900 placeholder-slate-400 text-sm uppercase
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent
                                   focus:bg-white transition"
                        >
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Masukkan NIK Anda. Contoh: EPE01.</p>
                </div>

                <button
                    type="submit"
                    class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3.5 rounded-xl
                           transition shadow-sm hover:shadow-md flex items-center justify-center gap-2 group"
                >
                    <span>Kirim permintaan</span>
                    <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition-transform"></i>
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-slate-100 text-center">
                <a href="{{ route('login') }}" class="text-sm font-semibold text-slate-700 hover:text-slate-900 hover:underline">Kembali ke halaman login</a>
            </div>
        </div>
    </div>
</div>
@endsection
