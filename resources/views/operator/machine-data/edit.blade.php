@extends('layouts.app')

@section('title', 'Edit Data Mesin')
@section('heading', 'Edit Data Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $shift = $sesi->shift;
    $warnaShift = $shift->warna ?? '#6366f1';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-amber-50/60 p-5 shadow-sm sm:p-8">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-amber-200/50 blur-3xl"></div>

        <div class="relative z-10">
            <a href="{{ route('operator.machine-data.index') }}" data-reveal
               class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-1.5 pr-4 text-xs font-medium text-slate-600 transition hover:bg-white hover:text-slate-900">
                <span class="flex h-7 w-7 items-center justify-center rounded-full bg-slate-900"><i data-lucide="arrow-left" class="h-3.5 w-3.5 text-white"></i></span>
                Kembali ke Data Mesin
            </a>

            <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">
                Edit Data Jam ke-{{ $dataMesin->jam_ke }}
            </h2>
            <p data-reveal class="mt-2 max-w-2xl text-sm text-slate-500">
                {{ $dataMesin->mesin->nama_mesin ?? '-' }} &bull; {{ $dataMesin->line->nama_line_produksi ?? '-' }}
                @if($slotRecord)
                    &bull; {{ $slotRecord['label'] }}
                @endif
            </p>
        </div>
    </section>

    <form method="POST" action="{{ route('operator.machine-data.update', $dataMesin) }}" data-reveal class="{{ $card }} overflow-hidden">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 gap-4 p-4 sm:p-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Shift</p>
                <p class="mt-1 inline-flex items-center gap-2 text-sm font-extrabold text-slate-900">
                    <span class="h-2.5 w-2.5 rounded-full" style="background: {{ $warnaShift }}"></span>
                    {{ $shift->nama_shift }}
                </p>
                <p class="text-xs tabular-nums text-slate-500">{{ substr($shift->jam_mulai, 0, 5) }} &ndash; {{ substr($shift->jam_selesai, 0, 5) }}</p>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Slot Jam</p>
                <p class="mt-1 text-sm font-extrabold tabular-nums text-slate-900">
                    {{ $dataMesin->slot_mulai_at->format('H:i') }} &ndash; {{ $dataMesin->slot_selesai_at->format('H:i') }}
                </p>
                <p class="text-xs text-slate-500">{{ $dataMesin->tanggal->translatedFormat('d M Y') }}</p>
            </div>

            <div>
                <label for="jumlah_produksi" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Jumlah Produksi</label>
                <input type="number" name="jumlah_produksi" id="jumlah_produksi" min="0" max="1000000" required
                       value="{{ old('jumlah_produksi', $dataMesin->jumlah_produksi) }}"
                       class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                @error('jumlah_produksi')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="jumlah_reject" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Jumlah Reject</label>
                <input type="number" name="jumlah_reject" id="jumlah_reject" min="0" max="1000000" required
                       value="{{ old('jumlah_reject', $dataMesin->jumlah_reject) }}"
                       class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-semibold tabular-nums text-slate-900 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                @error('jumlah_reject')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kondisi_mesin" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Kondisi Mesin</label>
                <select name="kondisi_mesin" id="kondisi_mesin"
                        class="h-11 w-full rounded-2xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">
                    <option value="">- Tidak diisi -</option>
                    @foreach($kondisiOptions as $nilai => $label)
                        <option value="{{ $nilai }}" {{ old('kondisi_mesin', $dataMesin->kondisi_mesin) === $nilai ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @error('kondisi_mesin')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="catatan" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-500">Catatan</label>
                <textarea name="catatan" id="catatan" rows="3" maxlength="1000"
                          class="w-full rounded-2xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-700 focus:border-slate-900 focus:outline-none focus:ring-2 focus:ring-slate-900/10">{{ old('catatan', $dataMesin->catatan) }}</textarea>
                @error('catatan')
                    <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50 px-4 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
            <a href="{{ route('operator.machine-data.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-600 transition hover:bg-slate-100">
                <i data-lucide="x" class="h-4 w-4"></i>
                <span>Batal</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800">
                <i data-lucide="save" class="h-4 w-4"></i>
                <span>Perbarui Data</span>
            </button>
        </div>
    </form>

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush
