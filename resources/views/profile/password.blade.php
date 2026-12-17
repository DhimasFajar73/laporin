@extends('layouts.app')

@section('title', 'Ganti Password')
@section('heading', 'Ganti Password')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i>
                    Keamanan Akun
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Ganti Password
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Silakan perbarui password Anda untuk menjaga keamanan akun.
                </p>
            </div>

            <a href="{{ route('profile.edit') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali ke Profil</span>
            </a>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- FORM CARD                                     --}}
    {{-- ============================================ --}}
    <form method="POST" action="{{ route('profile.password.update') }}" class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
        @csrf

        <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                    <i data-lucide="lock" class="h-5 w-5 text-brand-300"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Informasi Password</h3>
                    <p class="text-sm text-slate-500">Masukkan password lama dan password baru Anda.</p>
                </div>
            </div>
        </div>

        <div class="p-4 sm:p-6 lg:p-8">
            
            @if(session('warning'))
                <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0"></i>
                        <p>{{ session('warning') }}</p>
                    </div>
                </div>
            @endif

            <div class="max-w-xl space-y-6">
                
                {{-- PASSWORD LAMA --}}
                <div>
                    <label for="password_lama" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Password Lama <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="key" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_lama" name="password_lama" autocomplete="current-password" required
                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>
                    @error('password_lama')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- PASSWORD BARU --}}
                <div>
                    <label for="password" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Password Baru <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="lock" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required
                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>
                    <p class="mt-2 text-xs text-slate-400">Gunakan minimal 8 karakter dengan kombinasi huruf besar, huruf kecil, dan angka.</p>
                    @include('partials.password-requirements', ['field' => 'password'])
                    @error('password')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- KONFIRMASI PASSWORD BARU --}}
                <div>
                    <label for="password_confirmation" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <i data-lucide="check-circle-2" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required
                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    </div>
                    @error('password_confirmation')
                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>
        </div>

        <div class="border-t border-slate-100 bg-slate-50 px-4 py-4 sm:px-6 lg:px-8 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
            <a href="{{ route('profile.edit') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Batal</span>
            </a>
            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                <i data-lucide="save" class="h-4 w-4 text-brand-300"></i>
                <span>Simpan Password</span>
            </button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush