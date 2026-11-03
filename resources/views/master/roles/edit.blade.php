
@extends('layouts.app')

@section('title', 'Edit Role')
@section('heading', 'Edit Role')

@section('content')

@php
    $isOwnRole = auth()->check()
        && (int) auth()->user()->id_role === (int) $role->id_role;
@endphp

{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">
    <div class="flex items-center gap-2 mb-2">
        <a
            href="{{ route('master.roles.index') }}"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition"
        >
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>

        <span class="text-xs font-medium text-slate-400">
            Kembali ke daftar role
        </span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">
        Edit Role
    </h2>

    <p class="text-sm text-slate-500 mt-1">
        Atur nama role, deskripsi, access profile, dan permission setiap modul.
    </p>
</div>


{{-- ============================================ --}}
{{-- ALERT KHUSUS ROLE SENDIRI --}}
{{-- ============================================ --}}
@if($isOwnRole)
    <div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-800 flex items-start gap-3">
        <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0 mt-0.5"></i>

        <div>
            <strong class="block mb-1">
                Role yang sedang digunakan
            </strong>

            <p>
                Role ini sedang digunakan oleh akunmu. Demi keamanan,
                nama role dan hak aksesnya tidak dapat diubah melalui akun ini.
                Gunakan akun lain yang mempunyai izin pengelolaan role jika
                perubahan memang diperlukan.
            </p>
        </div>
    </div>
@endif


{{-- ============================================ --}}
{{-- ALERT ERROR VALIDASI --}}
{{-- ============================================ --}}
@if($errors->has('role'))
    <div class="mb-5 p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
        {{ $errors->first('role') }}
    </div>
@endif


{{-- ============================================ --}}
{{-- FORM EDIT ROLE --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ route('master.roles.update', $role) }}"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>
    @csrf
    @method('PUT')

    <div class="p-4 sm:p-6 {{ $isOwnRole ? 'opacity-60 pointer-events-none select-none' : '' }}">
        @include('master.roles.form', [
            'role' => $role,
            'profiles' => $profiles,
            'permissions' => $permissions,
            'permissionGroups' => $permissionGroups,

            // Penting: gunakan token asli yang tersimpan di database.
            // Jangan gunakan expandedPermissions() di sini.
            'selected' => $selected ?? $role->accessTokens(),

            'locked' => $isOwnRole,
        ])
    </div>

    {{-- ============================================ --}}
    {{-- FORM ACTIONS --}}
    {{-- ============================================ --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">

        <div class="text-xs text-amber-700 flex items-start gap-2">
            @if($isOwnRole)
                <i data-lucide="lock" class="w-4 h-4 shrink-0 mt-0.5"></i>

                <span>
                    Role akun sendiri tidak dapat diubah melalui halaman ini.
                </span>
            @endif
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
            <a
                href="{{ route('master.roles.index') }}"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-100 transition"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Kembali</span>
            </a>

            @unless($isOwnRole)
                <button
                    type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition"
                >
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Simpan Perubahan</span>
                </button>
            @endunless
        </div>

    </div>
</form>

@endsection