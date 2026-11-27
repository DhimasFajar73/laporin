@extends('layouts.app')

@section('title', 'Edit Role')
@section('heading', 'Edit Role')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    $isOwnRole = auth()->check()
        && (int) auth()->user()->id_role === (int) $role->id_role;
@endphp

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
                    Master Data
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Edit Role
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Atur nama role, deskripsi, access profile, dan permission setiap modul.
                </p>
            </div>

            <a href="{{ route('master.roles.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- ALERT KHUSUS ROLE SENDIRI --}}
    {{-- ============================================ --}}
    @if($isOwnRole)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-white/80">
                    <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-600"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm font-bold text-amber-900">Role yang sedang digunakan</h3>
                    <p class="mt-1 text-xs sm:text-sm text-amber-800 leading-relaxed">
                        Role ini sedang digunakan oleh akunmu. Demi keamanan, nama role dan hak aksesnya tidak dapat diubah melalui akun ini. Gunakan akun lain yang mempunyai izin pengelolaan role jika perubahan memang diperlukan.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- ============================================ --}}
    {{-- FORM EDIT ROLE                                --}}
    {{-- ============================================ --}}
    <form method="POST" action="{{ route('master.roles.update', $role) }}" class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="p-4 sm:p-6 lg:p-8 {{ $isOwnRole ? 'opacity-60 pointer-events-none select-none' : '' }}">
            @include('master.roles.form', [
                'role' => $role,
                'profiles' => $profiles,
                'permissions' => $permissions,
                'permissionGroups' => $permissionGroups,
                'selected' => $selected ?? $role->accessTokens(),
                'locked' => $isOwnRole,
            ])
        </div>

        {{-- Form Actions --}}
        <div class="px-4 sm:px-6 lg:px-8 py-5 bg-slate-50 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <div class="text-xs text-amber-700 flex items-start gap-2">
                @if($isOwnRole)
                    <i data-lucide="lock" class="h-4 w-4 shrink-0 mt-0.5"></i>
                    <span>Role akun sendiri tidak dapat diubah melalui halaman ini.</span>
                @endif
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <a href="{{ route('master.roles.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                    <span>Batal</span>
                </a>

                @unless($isOwnRole)
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="save" class="h-4 w-4 text-brand-300"></i>
                        <span>Simpan Perubahan</span>
                    </button>
                @endunless
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush