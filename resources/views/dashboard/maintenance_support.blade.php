@extends('layouts.app')
@section('title', 'Dashboard Maintenance Support')
@section('heading', 'Dashboard')

@section('content')
@php
    $user = auth()->user();

    $canMachineStats      = $user->hasPermission('dashboard.machine_stats');
    $canMachinesAttention = $user->hasPermission('dashboard.machines_attention');
    $canReadMachine       = $user->hasPermission('mesin.read');

    $totalMesin = (int) ($stats['total_mesin'] ?? 0);

    $statCards = [
        [
            'key'    => 'total_mesin',
            'label'  => 'Total Mesin',
            'icon'   => 'cpu',
            'accent' => 'text-slate-700',
            'bg'     => 'bg-slate-100',
            'ring'   => 'ring-slate-200',
            'hint'   => 'Seluruh mesin terdaftar',
        ],
        [
            'key'    => 'mesin_baik',
            'label'  => 'Kondisi Baik',
            'icon'   => 'check-circle-2',
            'accent' => 'text-emerald-600',
            'bg'     => 'bg-emerald-50',
            'ring'   => 'ring-emerald-100',
            'hint'   => 'Tidak ada gangguan',
        ],
        [
            'key'    => 'mesin_rusak',
            'label'  => 'Mesin Rusak',
            'icon'   => 'alert-triangle',
            'accent' => 'text-red-600',
            'bg'     => 'bg-red-50',
            'ring'   => 'ring-red-100',
            'hint'   => 'Perlu tindakan',
        ],
        [
            'key'    => 'mesin_maintenance',
            'label'  => 'Maintenance',
            'icon'   => 'wrench',
            'accent' => 'text-amber-600',
            'bg'     => 'bg-amber-50',
            'ring'   => 'ring-amber-100',
            'hint'   => 'Dalam perawatan',
        ],
    ];

    // Hitung persentase kondisi baik untuk progress bar
    $pBaik = $totalMesin > 0 ? round((($stats['mesin_baik'] ?? 0) / $totalMesin) * 100) : 0;
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO / SAMBUTAN ============ --}}
    <section class="relative overflow-hidden rounded-2xl sm:rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-slate-100 p-5 sm:p-6 lg:p-7">
        <div class="pointer-events-none absolute -top-16 -right-10 h-48 w-48 rounded-full bg-slate-200/50 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-10 h-48 w-48 rounded-full bg-emerald-200/30 blur-3xl"></div>

        <div class="relative z-10 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white/80 px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                    Maintenance Support
                </span>
                <h2 class="mt-2.5 text-xl font-extrabold tracking-tight text-slate-900 sm:text-2xl lg:text-3xl">
                    Selamat datang, {{ $user->nama_user }}
                </h2>
                <p class="mt-1.5 text-sm text-slate-500">
                    Pantau kondisi mesin dan kelola data mesin di line produksi.
                </p>
            </div>

            @if($canReadMachine)
                <a href="{{ route('mesin.index') }}"
                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-900 focus-visible:ring-offset-2">
                    <i data-lucide="cpu" class="h-4 w-4"></i>
                    <span>Kelola Mesin</span>
                    <i data-lucide="arrow-up-right" class="h-4 w-4 opacity-70"></i>
                </a>
            @endif
        </div>

        {{-- Mini progress kondisi baik (hanya jika ada data) --}}
        @if($canMachineStats && $totalMesin > 0)
            <div class="relative z-10 mt-5 rounded-xl border border-slate-200/80 bg-white/70 p-3 sm:p-4">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-600">Kesehatan armada mesin</span>
                    <span class="text-xs font-bold text-slate-900">{{ $pBaik }}% baik</span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-200/70">
                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-700" style="width: {{ $pBaik }}%"></div>
                </div>
                <p class="mt-1.5 text-[11px] text-slate-500">
                    {{ $stats['mesin_baik'] ?? 0 }} dari {{ $totalMesin }} mesin dalam kondisi baik.
                </p>
            </div>
        @endif
    </section>

    {{-- ============ STATISTIK MESIN ============ --}}
    @if($canMachineStats)
        <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach($statCards as $card)
                @php $value = (int) ($stats[$card['key']] ?? 0); @endphp
                <div class="group relative overflow-hidden rounded-2xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
                    <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl {{ $card['bg'] }} ring-1 {{ $card['ring'] }} transition group-hover:scale-110">
                        <i data-lucide="{{ $card['icon'] }}" class="h-5 w-5 {{ $card['accent'] }}"></i>
                    </div>
                    <p class="text-xs font-medium text-slate-500">{{ $card['label'] }}</p>
                    <p class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ $value }}</p>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $card['hint'] }}</p>
                </div>
            @endforeach
        </section>
    @endif

    {{-- ============ MESIN PERLU PERHATIAN ============ --}}
    @if($canMachinesAttention)
        <section class="overflow-hidden rounded-2xl border border-slate-200/70 bg-white shadow-sm">
            <div class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 ring-1 ring-red-100">
                        <i data-lucide="alert-triangle" class="h-5 w-5 text-red-600"></i>
                    </span>
                    <div class="min-w-0">
                        <h3 class="font-bold text-slate-900">Mesin Perlu Perhatian</h3>
                        <p class="text-xs text-slate-500">Mesin dengan kondisi rusak ringan / berat</p>
                    </div>
                </div>

                @if($canReadMachine)
                    <a href="{{ route('mesin.index') }}"
                       class="inline-flex items-center gap-1.5 self-start rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white sm:self-auto">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>

            {{-- Tabel (desktop / tablet) --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Kode Mesin</th>
                            <th scope="col" class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Nama Mesin</th>
                            <th scope="col" class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line</th>
                            <th scope="col" class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Gedung</th>
                            <th scope="col" class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Kondisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mesinRusak as $m)
                            @php $isBerat = $m->kondisi_mesin === 'rusak_berat'; @endphp
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-3 sm:px-6">
                                    <span class="font-mono text-xs font-semibold text-slate-900">{{ $m->kode_mesin }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $m->nama_mesin }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $m->line?->nama_line_produksi ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $m->line?->gedung?->nama_gedung ?? '-' }}</td>
                                <td class="px-4 py-3 sm:px-6">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold {{ $isBerat ? 'bg-red-50 text-red-700 ring-1 ring-red-100' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-100' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $isBerat ? 'bg-red-500' : 'bg-amber-500' }}"></span>
                                        {{ $isBerat ? 'Rusak Berat' : 'Rusak Ringan' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-xs flex-col items-center">
                                        <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 ring-1 ring-emerald-100">
                                            <i data-lucide="check-circle-2" class="h-6 w-6 text-emerald-600"></i>
                                        </span>
                                        <p class="text-sm font-semibold text-slate-800">Semua mesin dalam kondisi baik</p>
                                        <p class="mt-1 text-xs text-slate-500">Tidak ada mesin yang perlu perhatian saat ini.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Kartu (mobile) --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @forelse($mesinRusak as $m)
                    @php $isBerat = $m->kondisi_mesin === 'rusak_berat'; @endphp
                    <div class="flex items-start gap-3 px-4 py-3">
                        <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl {{ $isBerat ? 'bg-red-50 ring-1 ring-red-100' : 'bg-amber-50 ring-1 ring-amber-100' }}">
                            <i data-lucide="{{ $isBerat ? 'alert-octagon' : 'alert-triangle' }}" class="h-4 w-4 {{ $isBerat ? 'text-red-600' : 'text-amber-600' }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <p class="truncate text-sm font-semibold text-slate-900">{{ $m->nama_mesin }}</p>
                                <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $isBerat ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $isBerat ? 'Berat' : 'Ringan' }}
                                </span>
                            </div>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-400">{{ $m->kode_mesin }}</p>
                            <p class="mt-1 truncate text-xs text-slate-600">
                                {{ $m->line?->nama_line_produksi ?? '-' }} · {{ $m->line?->gedung?->nama_gedung ?? '-' }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-12 text-center">
                        <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 ring-1 ring-emerald-100">
                            <i data-lucide="check-circle-2" class="h-6 w-6 text-emerald-600"></i>
                        </span>
                        <p class="text-sm font-semibold text-slate-800">Semua mesin dalam kondisi baik</p>
                        <p class="mt-1 text-xs text-slate-500">Tidak ada mesin yang perlu perhatian saat ini.</p>
                    </div>
                @endforelse
            </div>

            @if($canReadMachine && $mesinRusak->isNotEmpty())
                <div class="border-t border-slate-100 px-4 py-3 text-center sm:hidden">
                    <a href="{{ route('mesin.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                        Lihat Semua Mesin →
                    </a>
                </div>
            @endif
        </section>
    @endif

</div>
@endsection