@extends('layouts.app')

@section('title', 'Riwayat Kerusakan Mesin')
@section('heading', 'Riwayat Kerusakan Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in = 'w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $filter = request()->only(['search', 'gedung']);
    $kartu = [
        ['Total Kerusakan', 'triangle-alert', $ringkasan['kerusakan']],
        ['Mesin Terdampak', 'cpu', $ringkasan['mesin']],
        ['Belum Selesai', 'clock', $ringkasan['belum_selesai']],
    ];
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    <section class="{{ $card }} p-5 sm:p-8">
        <h2 class="text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl">Riwayat Kerusakan Mesin</h2>
        <p class="mt-3 text-sm text-slate-500 sm:text-base">
            Mesin yang dilaporkan rusak, diurutkan dari yang paling sering. Laporan yang ditolak Leader tidak dihitung.
        </p>
    </section>

    <section class="{{ $card }} space-y-4 p-4 sm:p-5">
        <div class="flex flex-wrap gap-2">
            @foreach($pilihanPeriode as $hari => $label)
                <a href="{{ route('mesin.riwayat', array_merge($filter, ['periode' => $hari])) }}"
                   @if($periode === $hari) aria-current="true" @endif
                   class="rounded-full border px-3 py-1.5 text-xs font-semibold transition {{ $periode === $hari ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('mesin.riwayat') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <input type="hidden" name="periode" value="{{ $periode }}">
            <input type="text" name="search" value="{{ request('search') }}" autocomplete="off"
                   aria-label="Cari mesin" placeholder="Cari kode atau nama mesin..." class="{{ $in }}">
            <select name="gedung" aria-label="Gedung" class="{{ $in }} shrink-0 lg:w-48">
                <option value="">Semua Gedung</option>
                @foreach($gedungs as $g)
                    <option value="{{ $g->id_gedung }}" @selected((string) request('gedung') === (string) $g->id_gedung)>{{ $g->nama_gedung }}</option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 lg:w-auto">
                <i data-lucide="search" class="h-4 w-4"></i> Cari
            </button>
        </form>
    </section>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 sm:gap-4">
        @foreach($kartu as [$label, $ikon, $nilai])
            <div class="{{ $card }} p-4 sm:p-5">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                    <i data-lucide="{{ $ikon }}" class="h-3.5 w-3.5"></i> {{ $label }}
                </div>
                <p class="mt-2 text-2xl font-black tabular-nums text-slate-900">{{ $nilai }}</p>
            </div>
        @endforeach
    </div>

    <section class="{{ $card }} overflow-hidden">
        <div class="overflow-x-auto p-3 sm:p-5">
            <table class="table-standard w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Mesin</th>
                        <th>Line</th>
                        <th>Gedung</th>
                        <th>Jumlah Kerusakan</th>
                        <th>Terakhir Rusak</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mesin as $m)
                        <tr>
                            <td>
                                <p class="font-semibold text-slate-900">{{ $m->nama_mesin }}</p>
                                <p class="font-mono text-[11px] text-slate-500">{{ $m->kode_mesin }}</p>
                            </td>
                            <td class="text-slate-600">{{ $m->line?->kode_line ?? '-' }}</td>
                            <td class="text-slate-600">{{ $m->line?->gedung?->nama_gedung ?? '-' }}</td>
                            <td class="whitespace-nowrap font-semibold tabular-nums text-slate-900">{{ $m->jumlah_kerusakan }} kali</td>
                            <td class="whitespace-nowrap text-slate-600">{{ $m->terakhir_rusak?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-right">
                                <a href="{{ route('mesin.riwayat.show', ['mesin' => $m, 'periode' => $periode]) }}"
                                   class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-14 text-center text-sm text-slate-400">Tidak ada kerusakan mesin pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($mesin->hasPages())
            <div class="border-t border-slate-100 p-4 sm:p-5">{{ $mesin->links() }}</div>
        @endif
    </section>
</div>
@endsection
