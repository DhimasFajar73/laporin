@extends('layouts.app')

@section('title', 'Penggunaan Mesin')
@section('heading', 'Penggunaan Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-emerald-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-emerald-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-indigo-200/40 blur-3xl"></div>

        <div class="relative z-10 max-w-2xl">
            <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600">
                <span class="h-2 w-2 rounded-full {{ $sesi ? 'bg-emerald-500' : 'bg-slate-400' }}"></span>
                {{ $sesi ? 'Sedang bekerja' : 'Belum bekerja' }}
            </div>

            <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                Penggunaan Mesin
            </h2>
            <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                Mesin yang sedang kamu pakai, hasil produksinya, dan riwayat sesi sebelumnya.
            </p>
        </div>
    </section>

    {{-- ============ SESI AKTIF ============ --}}
    @if($sesi)
        <section data-reveal class="{{ $card }} flex flex-col gap-5 p-4 sm:p-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-white">
                    <i data-lucide="cpu" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <h3 class="truncate text-lg font-extrabold text-slate-900">{{ $sesi->mesin->nama_mesin ?? '-' }}</h3>
                    <p class="text-xs text-slate-500">
                        {{ $sesi->mesin->kode_mesin ?? '-' }} &bull; {{ $sesi->mesin?->line?->nama_line_produksi ?? '-' }}
                    </p>
                    <p class="mt-1 text-xs tabular-nums text-slate-500">
                        {{ $sesi->shift->nama_shift ?? '-' }}
                        {{ $sesi->shift_mulai_at->format('H:i') }} &ndash; {{ $sesi->shift_selesai_at->format('H:i') }}
                        &bull; Check in {{ $sesi->check_in_at->format('H:i') }}
                    </p>
                </div>
            </div>

            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <a href="{{ route('operator.machine-data.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100">
                    <i data-lucide="clipboard-list" class="h-4 w-4"></i>
                    <span>Isi Data Mesin</span>
                </a>

                @access('operator.checkin')
                    <form method="POST" action="{{ route('operator.checkin.checkout') }}"
                          onsubmit="return confirm('Check out sekarang? Input data mesin untuk sesi ini akan ditutup.');">
                        @csrf
                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-rose-600 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-rose-600/20 transition hover:-translate-y-0.5 hover:bg-rose-500 sm:w-auto">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                            <span>Check Out Sekarang</span>
                        </button>
                    </form>
                @endaccess
            </div>
        </section>

        @include('operator.machine-usage._hasil')
    @else
        <section data-reveal class="{{ $card }} flex flex-col items-center gap-3 p-8 text-center">
            <span class="flex h-14 w-14 items-center justify-center rounded-2xl border border-slate-100 bg-slate-50">
                <i data-lucide="cpu" class="h-7 w-7 text-slate-400"></i>
            </span>
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Belum ada mesin yang dipakai</h3>
                <p class="mt-1 text-sm text-slate-500">Check in dan pilih mesin untuk mulai mencatat produksi.</p>
            </div>
            @access('operator.checkin')
                <a href="{{ route('operator.checkin.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800">
                    <i data-lucide="fingerprint" class="h-4 w-4"></i>
                    <span>Buka Check In</span>
                </a>
            @endaccess
        </section>
    @endif

    {{-- ============ RIWAYAT SESI ============ --}}
    <section data-reveal class="{{ $card }} overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4 sm:p-5">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Riwayat Penggunaan</h3>
                <p class="mt-0.5 text-xs text-slate-500">Sesi yang sudah selesai beserta hasilnya.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-600">
                <i data-lucide="history" class="h-3.5 w-3.5"></i>
                {{ $riwayat->total() }} sesi
            </span>
        </div>

        <div class="overflow-x-auto p-3 sm:p-5">
            <table class="table-standard w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Shift</th>
                        <th>Mesin</th>
                        <th>Waktu Pakai</th>
                        <th>Produksi</th>
                        <th>Reject</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayat as $r)
                        <tr>
                            <td class="whitespace-nowrap font-semibold text-slate-900">{{ $r->tanggal_shift->translatedFormat('d M Y') }}</td>
                            <td class="text-slate-700">{{ $r->shift->nama_shift ?? '-' }}</td>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $r->mesin->nama_mesin ?? '-' }}</p>
                                <p class="text-[11px] text-slate-500">{{ $r->mesin->kode_mesin ?? '' }}</p>
                            </td>
                            <td class="whitespace-nowrap tabular-nums text-slate-600">
                                {{ $r->check_in_at->format('H:i') }} &ndash; {{ $r->check_out_at?->format('H:i') ?? '-' }}
                            </td>
                            @if($r->data_mesin_count > 0)
                                <td class="whitespace-nowrap tabular-nums font-semibold text-slate-700">{{ number_format((int) $r->total_produksi) }}</td>
                                <td class="whitespace-nowrap tabular-nums font-semibold {{ $r->total_reject > 0 ? 'text-rose-600' : 'text-slate-500' }}">{{ number_format((int) $r->total_reject) }}</td>
                            @else
                                <td class="whitespace-nowrap text-xs text-slate-400">Tidak ada data</td>
                                <td></td>
                            @endif
                            <td class="text-right">
                                <a href="{{ route('operator.machine-usage.show', $r) }}"
                                   class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-14 text-center text-sm text-slate-400">Belum ada sesi yang selesai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($riwayat->hasPages())
            <div class="border-t border-slate-100 p-4 sm:p-5">{{ $riwayat->links() }}</div>
        @endif
    </section>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush
