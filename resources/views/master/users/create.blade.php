@extends('layouts.app')

@section('title', 'Tambah User')
@section('heading', 'Tambah User')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('master.users.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke daftar user</span>
    </div>

    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Tambah User Baru</h2>
    <p class="text-sm text-slate-500 mt-1">
        Tambahkan pengguna baru ke sistem LaporIN.
    </p>
</div>

{{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ route('master.users.store') }}"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>

    @csrf

    {{-- Form Body --}}
    {{-- Semua section (Identitas, Akses, Status Akun) ada di form.blade.php --}}
    <div class="p-4 sm:p-6">
        @include('master.users.form', [
            'editing' => false,
        ])
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">

        <a href="{{ route('master.users.index') }}"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                  border border-slate-200 bg-white text-sm font-semibold text-slate-600
                  hover:bg-slate-100 transition">
            <i data-lucide="x" class="w-4 h-4"></i>
            <span>Batal</span>
        </a>

        <button type="submit"
                class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                       bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
            <i data-lucide="save" class="w-4 h-4"></i>
            <span>Simpan User</span>
        </button>

    </div>

</form>

@endsection