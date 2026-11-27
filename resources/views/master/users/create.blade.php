@extends('layouts.app')

@section('title', 'Tambah User')
@section('heading', 'Tambah User')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10">
            <a href="{{ route('master.users.index') }}" data-reveal
               class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                Kembali ke daftar user
            </a>

            <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                Tambah User Baru
            </h2>
            <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                Tambahkan pengguna baru ke sistem LaporIN.
            </p>
        </div>
    </section>

    {{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}

    {{-- ============ FORM ============ --}}
    <form
        method="POST"
        action="{{ route('master.users.store') }}"
        data-reveal
        class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm"
    >
        @csrf

        {{-- Semua section (Identitas, Masa Kerja, Akses, Status Akun) ada di form.blade.php --}}
        <div class="p-4 sm:p-8">
            @include('master.users.form', [
                'editing' => false,
            ])
        </div>

        {{-- Aksi --}}
        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-8">
            <a href="{{ route('master.users.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Batal</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800">
                <i data-lucide="save" class="h-4 w-4"></i>
                <span>Simpan User</span>
            </button>
        </div>
    </form>

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush