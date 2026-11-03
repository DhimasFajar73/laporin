@extends('layouts.app')

@section('title', 'Perbaiki Laporan')
@section('heading', 'Perbaiki Laporan')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER                                   --}}
{{-- ============================================ --}}
<div class="mb-5 sm:mb-6">

    {{-- Breadcrumb --}}
    <div class="flex items-center gap-2 mb-2">
        <a href="{{ route('laporan.index') }}"
           class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white
                  text-slate-500 hover:bg-slate-50 hover:text-slate-900 transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
        </a>
        <span class="text-xs font-medium text-slate-400">Kembali ke riwayat laporan</span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Perbaiki Laporan</h2>
            <p class="text-sm text-slate-500 mt-1">
                Laporan ini ditolak Leader dan dapat dikirim ulang.
            </p>
        </div>

        {{-- Tiket --}}
        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 shrink-0">
            <i data-lucide="ticket" class="w-3.5 h-3.5 text-slate-500"></i>
            <span class="text-xs font-mono font-semibold text-slate-700">
                {{ $laporan->nomor_tiket }}
            </span>
        </span>
    </div>
</div>


{{-- ============================================ --}}
{{-- BANNER KHUSUS: DITOLAK                        --}}
{{-- ============================================ --}}
{{-- Catatan: Banner ini KHUSUS halaman ini, bukan session flash --}}
<div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 flex items-start gap-3">
    <i data-lucide="alert-triangle" class="w-5 h-5 text-amber-600 shrink-0 mt-0.5"></i>
    <div>
        <strong class="block text-sm text-amber-900">Laporan Anda ditolak</strong>
        <p class="text-xs text-amber-700 mt-0.5">
            Silakan perbaiki data di bawah ini, lalu kirim ulang untuk diverifikasi ulang oleh Leader.
        </p>
    </div>
</div>

{{-- Catatan: Alert errors sudah ditangani global di layouts/app.blade.php --}}


{{-- ============================================ --}}
{{-- FORM CARD                                     --}}
{{-- ============================================ --}}
<form
    method="POST"
    action="{{ route('laporan.update', $laporan) }}"
    enctype="multipart/form-data"
    class="rounded-2xl bg-white border border-slate-200 overflow-hidden"
>

    @csrf
    @method('PUT')

    {{-- Form Body --}}
    {{-- Semua field ada di laporan/form.blade.php --}}
    <div class="p-4 sm:p-6">
        @include('laporan.form', ['laporan' => $laporan])
    </div>

    {{-- Form Actions --}}
    <div class="px-4 sm:px-6 py-4 bg-slate-50 border-t border-slate-100
                flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2">

        {{-- Info kiri --}}
        <p class="text-xs text-slate-500 sm:order-1 order-2">
            <i data-lucide="info" class="w-3.5 h-3.5 inline-block -mt-0.5 mr-1"></i>
            Perubahan akan menggantikan laporan sebelumnya.
        </p>

        {{-- Tombol kanan --}}
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 sm:order-2 order-1">

            <a href="{{ route('laporan.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                      border border-slate-200 bg-white text-sm font-semibold text-slate-600
                      hover:bg-slate-100 transition">
                <i data-lucide="x" class="w-4 h-4"></i>
                <span>Batal</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                           bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                <i data-lucide="send" class="w-4 h-4"></i>
                <span>Kirim Ulang</span>
            </button>

        </div>

    </div>

</form>

@endsection