@extends('layouts.app')

@section('title', 'Perbaiki Laporan')
@section('heading', 'Perbaiki Laporan')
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
                <div class="inline-flex items-center gap-2 rounded-full border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-700 backdrop-blur-md">
                    <i data-lucide="alert-triangle" class="h-3.5 w-3.5"></i>
                    Perbaikan Laporan
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Perbaiki Laporan
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Laporan <strong class="text-slate-900">{{ $laporan->nomor_tiket }}</strong> ditolak Leader dan dapat dikirim ulang.
                </p>
            </div>

            <a href="{{ route('laporan.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- BANNER DITOLAK                                --}}
    {{-- ============================================ --}}
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
        <div class="flex items-start gap-3">
            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-amber-200 bg-white/80">
                <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-600"></i>
            </div>
            <div class="min-w-0">
                <h3 class="text-sm font-bold text-amber-900">Laporan Anda ditolak</h3>
                <p class="mt-1 text-xs sm:text-sm text-amber-800 leading-relaxed">
                    Silakan perbaiki data di bawah ini, lalu kirim ulang untuk diverifikasi ulang oleh Leader.
                </p>
            </div>
        </div>
    </div>

    {{-- ============================================ --}}
    {{-- FORM CARD                                     --}}
    {{-- ============================================ --}}
    <form method="POST" action="{{ route('laporan.update', $laporan) }}" enctype="multipart/form-data" class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
        @csrf
        @method('PUT')

        <div class="p-4 sm:p-6 lg:p-8">
            @include('laporan.form', ['laporan' => $laporan])
        </div>

        {{-- Form Actions --}}
        <div class="px-4 sm:px-6 lg:px-8 py-5 bg-slate-50 border-t border-slate-100 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <p class="text-xs text-slate-500 order-2 sm:order-1">
                <i data-lucide="info" class="inline h-3.5 w-3.5 -mt-0.5 mr-1"></i>
                Perubahan akan menggantikan laporan sebelumnya.
            </p>
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 order-1 sm:order-2">
                <a href="{{ route('laporan.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    <i data-lucide="x" class="h-4 w-4"></i>
                    <span>Batal</span>
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                    <i data-lucide="send" class="h-4 w-4 text-brand-300"></i>
                    <span>Kirim Ulang</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush