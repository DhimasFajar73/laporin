@extends('layouts.app')

@section('title', 'Dashboard Teknisi')
@section('heading', 'Dashboard')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $user = auth()->user();
    $canReadRecent = $user->hasPermission('dashboard.recent_reports');
    $canQueue = $user->hasPermission('laporan.queue');
    $hasAction = $user->hasAnyPermission(['laporan.queue', 'laporan.repair']);

    $statCards = [
        [
            'key' => 'antrean',
            'label' => 'Antrean',
            'icon' => 'inbox',
            'accent' => 'text-blue-600',
            'bg' => 'bg-blue-50',
            'ring' => 'ring-blue-100',
            'hint' => 'Menunggu diambil'
        ],
        [
            'key' => 'dikerjakan',
            'label' => 'Dikerjakan',
            'icon' => 'wrench',
            'accent' => 'text-amber-600',
            'bg' => 'bg-amber-50',
            'ring' => 'ring-amber-100',
            'hint' => 'Sedang proses perbaikan'
        ],
        [
            'key' => 'menunggu_verifikasi',
            'label' => 'Menunggu Verifikasi',
            'icon' => 'clock',
            'accent' => 'text-indigo-600',
            'bg' => 'bg-indigo-50',
            'ring' => 'ring-indigo-100',
            'hint' => 'Menunggu pengecekan leader'
        ],
        [
            'key' => 'selesai',
            'label' => 'Selesai',
            'icon' => 'check-circle-2',
            'accent' => 'text-emerald-600',
            'bg' => 'bg-emerald-50',
            'ring' => 'ring-emerald-100',
            'hint' => 'Pekerjaan rampung'
        ],
    ];
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                    </span>
                    Teknisi Aktif
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Selamat datang, {{ $user->nama_user }}
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Pantau antrean dan progres pekerjaan perbaikan mesin Anda hari ini.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 lg:self-auto">
                <a href="{{ route('profile.password') }}" data-reveal
                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="key-round" class="h-4 w-4"></i>
                    <span>Ganti Password</span>
                </a>

                @if($canQueue)
                    <a href="{{ route('teknisi.laporan.index') }}" data-reveal
                       class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="list-checks" class="h-4 w-4"></i>
                        <span>Buka Antrean</span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ STATISTIK ============ --}}
    @if($user->hasPermission('dashboard.report_stats'))
        <section class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach($statCards as $card)
                @php $value = (int) ($stats[$card['key']] ?? 0); @endphp
                <div data-reveal class="group relative overflow-hidden rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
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

    {{-- ============ TABEL LAPORAN TERBARU ============ --}}
    @if($canReadRecent)
        <section data-reveal class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm">
            
            {{-- Card Header --}}
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-4 sm:px-6">
                <div>
                    <h3 class="font-bold text-slate-900">Laporan Terbaru</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Daftar tiket perbaikan terbaru di area Anda.</p>
                </div>
                @if($canQueue)
                    <a href="{{ route('teknisi.laporan.index') }}" class="hidden shrink-0 items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-900 hover:text-white sm:inline-flex">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>

            {{-- Table (Desktop) --}}
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Tiket</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Mesin</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
                            @if($hasAction)
                                <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 sm:px-6">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $item)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-3 align-middle sm:px-6">
                                    <span class="font-mono text-xs font-semibold text-slate-900">{{ $item->nomor_tiket }}</span>
                                </td>
                                <td class="px-4 py-3 align-middle text-slate-700">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-500">
                                            <i data-lucide="cpu" class="h-3.5 w-3.5"></i>
                                        </div>
                                        <span class="truncate">{{ $item->mesin?->nama_mesin ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                        <span class="h-1.5 w-1.5 rounded-full bg-slate-400"></span>
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>
                                @if($hasAction)
                                    <td class="px-4 py-3 text-right align-middle sm:px-6">
                                        <a href="{{ route('teknisi.laporan.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                            <span>Detail</span>
                                            <i data-lucide="arrow-up-right" class="h-3 w-3"></i>
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $hasAction ? 4 : 3 }}" class="px-6 py-14 text-center">
                                    <div class="mx-auto flex max-w-xs flex-col items-center">
                                        <span class="mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-50 ring-1 ring-slate-100">
                                            <i data-lucide="inbox" class="h-6 w-6 text-slate-400"></i>
                                        </span>
                                        <p class="text-sm font-semibold text-slate-800">Belum ada laporan</p>
                                        <p class="mt-1 text-xs text-slate-500">Saat ini tidak ada tiket perbaikan yang masuk ke area Anda.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Cards (Mobile) --}}
            <div class="divide-y divide-slate-100 sm:hidden">
                @forelse($recent as $item)
                    <div class="flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-semibold text-slate-900">{{ $item->nomor_tiket }}</p>
                                <p class="mt-0.5 truncate text-sm font-medium text-slate-700">{{ $item->mesin?->nama_mesin ?? '-' }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-700">
                                {{ $item->statusLabel() }}
                            </span>
                        </div>
                        @if($hasAction)
                            <a href="{{ route('teknisi.laporan.show', $item) }}" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                Lihat Detail
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        @endif
                    </div>
                @empty
                    <div class="px-4 py-12 text-center">
                        <span class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-slate-50 ring-1 ring-slate-100">
                            <i data-lucide="inbox" class="h-6 w-6 text-slate-400"></i>
                        </span>
                        <p class="text-sm font-semibold text-slate-800">Belum ada laporan</p>
                        <p class="mt-1 text-xs text-slate-500">Saat ini tidak ada tiket perbaikan.</p>
                    </div>
                @endforelse

                @if($canQueue && $recent->isNotEmpty())
                    <div class="px-4 py-3 text-center">
                        <a href="{{ route('teknisi.laporan.index') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                            Lihat Semua Antrean →
                        </a>
                    </div>
                @endif
            </div>

        </section>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush