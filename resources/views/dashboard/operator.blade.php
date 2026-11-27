@extends('layouts.app')

@section('title', 'Dashboard Operator')
@section('heading', 'Dashboard')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="user-check" class="h-3.5 w-3.5"></i>
                    Operator
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Halo, {{ auth()->user()->nama_user }}
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Pantau laporan kerusakan mesin yang telah Anda buat.
                </p>
            </div>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- STATISTIK LAPORAN                             --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('dashboard.report_stats'))
        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6">
            @foreach([
                ['label' => 'Total Laporan', 'value' => $stats['total_laporan'] ?? 0, 'icon' => 'file-text', 'bg' => 'bg-blue-100', 'iconColor' => 'text-blue-600'],
                ['label' => 'Menunggu', 'value' => $stats['menunggu'] ?? 0, 'icon' => 'clock', 'bg' => 'bg-amber-100', 'iconColor' => 'text-amber-600'],
                ['label' => 'Dalam Proses', 'value' => $stats['proses'] ?? 0, 'icon' => 'wrench', 'bg' => 'bg-purple-100', 'iconColor' => 'text-purple-600'],
                ['label' => 'Selesai', 'value' => $stats['selesai'] ?? 0, 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'iconColor' => 'text-emerald-600'],
            ] as $stat)
                <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-6">
                    <div class="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110">
                        <i data-lucide="{{ $stat['icon'] }}" class="h-6 w-6 {{ $stat['iconColor'] }}"></i>
                    </div>
                    <p class="mb-1 text-xs font-medium text-slate-500 sm:text-sm">{{ $stat['label'] }}</p>
                    <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-3 lg:gap-6">
        
        {{-- ============================================ --}}
        {{-- KOLOM KIRI: CHART STATUS                      --}}
        {{-- ============================================ --}}
        @if(auth()->user()->hasPermission('dashboard.report_stats'))
            <section data-reveal class="lg:col-span-1 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Status Laporan</h3>
                        <p class="mt-1 text-xs text-slate-500">Distribusi status laporan Anda.</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl border border-slate-200 bg-slate-50">
                        <i data-lucide="pie-chart" class="h-5 w-5 text-indigo-600"></i>
                    </span>
                </div>
                <div class="relative mx-auto" style="height: 250px; width: 100%; max-width: 300px;">
                    <canvas id="operatorStatusChart"></canvas>
                    <div class="pointer-events-none absolute inset-x-0 top-[38%] text-center">
                        <p class="text-2xl font-extrabold text-slate-900">{{ $stats['total_laporan'] ?? 0 }}</p>
                        <p class="text-[10px] font-medium uppercase tracking-wide text-slate-500">Total</p>
                    </div>
                </div>
            </section>
        @endif

        {{-- ============================================ --}}
        {{-- KOLOM KANAN: AKSI CEPAT                       --}}
        {{-- ============================================ --}}
        <section data-reveal class="lg:col-span-2 rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6 flex flex-col">
            <div class="mb-4 flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-slate-900">
                    <i data-lucide="zap" class="h-5 w-5 text-brand-300"></i>
                </span>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Aksi Cepat</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Akses menu yang sering Anda gunakan.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                @if(auth()->user()->hasPermission('laporan.create'))
                    <a href="{{ route('laporan.create') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-slate-900 p-4 transition duration-300 hover:-translate-y-1 hover:bg-slate-800 hover:shadow-lg">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/10">
                            <i data-lucide="plus-circle" class="h-6 w-6 text-white"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-white">Buat Laporan</p>
                            <p class="text-[11px] text-slate-300 mt-0.5">Laporkan kerusakan mesin</p>
                        </div>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-white/50 group-hover:text-white transition"></i>
                    </a>
                @endif
                
                @if(auth()->user()->hasPermission('laporan.history'))
                    <a href="{{ route('laporan.index') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-100">
                            <i data-lucide="history" class="h-6 w-6 text-blue-600"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-slate-900">Riwayat Laporan</p>
                            <p class="text-[11px] text-slate-500 mt-0.5">Lihat semua laporan Anda</p>
                        </div>
                        <i data-lucide="arrow-right" class="h-4 w-4 text-slate-300 group-hover:text-slate-900 transition"></i>
                    </a>
                @endif
                
                <a href="{{ route('profile.password') }}" class="group flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-lg {{ !auth()->user()->hasPermission('laporan.create') ? 'sm:col-span-2' : '' }}">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-purple-100">
                        <i data-lucide="key-round" class="h-6 w-6 text-purple-600"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-slate-900">Ganti Password</p>
                        <p class="text-[11px] text-slate-500 mt-0.5">Perbarui keamanan akun</p>
                    </div>
                    <i data-lucide="arrow-right" class="h-4 w-4 text-slate-300 group-hover:text-slate-900 transition"></i>
                </a>
            </div>
        </section>
    </div>

    {{-- ============================================ --}}
    {{-- TABEL LAPORAN TERBARU                         --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('dashboard.recent_reports'))
        <section data-reveal class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-4 py-5 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="list" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Laporan Terbaru Anda</h3>
                        <p class="text-sm text-slate-500">5 laporan terakhir yang Anda buat.</p>
                    </div>
                </div>
                @if(auth()->user()->hasPermission('laporan.history'))
                    <a href="{{ route('laporan.index') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <span>Lihat Semua</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                @endif
            </div>
            
            <div class="-mx-4 overflow-x-auto sm:mx-0">
                <table class="w-full min-w-[800px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urgensi</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            @if(auth()->user()->hasPermission('laporan.history'))
                                <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recent as $item)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-4 align-middle">
                                    <div class="font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket }}</div>
                                    <div class="mt-0.5 text-[10px] text-slate-400 whitespace-nowrap">{{ $item->tanggal_lapor?->format('d M Y H:i') }}</div>
                                </td>
                                <td class="px-4 py-4 align-middle text-xs text-slate-700 whitespace-nowrap">
                                    {{ $item->mesin?->nama_mesin ?? '-' }}
                                </td>
                                <td class="px-4 py-4 align-middle text-xs text-slate-700 whitespace-nowrap">
                                    {{ $item->line?->nama_line_produksi ?? '-' }}
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $item->urgencyLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700 whitespace-nowrap">
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>
                                @if(auth()->user()->hasPermission('laporan.history'))
                                    <td class="px-4 py-4 text-right align-middle">
                                        <a href="{{ route('laporan.show', $item) }}" class="inline-flex items-center gap-1 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                            <i data-lucide="eye" class="h-3 w-3"></i>
                                            <span>Detail</span>
                                        </a>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->hasPermission('laporan.history') ? 6 : 5 }}" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="file-x" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada laporan yang Anda buat.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if(auth()->user()->hasPermission('laporan.history'))
                <div class="border-t border-slate-100 bg-slate-50 p-4 text-center sm:hidden">
                    <a href="{{ route('laporan.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900">
                        <span>Lihat Semua Laporan</span>
                        <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                    </a>
                </div>
            @endif
        </section>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')

    {{-- Tambahkan Chart.js untuk Pie Chart --}}
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Chart === 'undefined') {
                console.error('Chart.js belum dimuat!');
                return;
            }

            // Setup default font
            Chart.defaults.font.family = "'Inter', sans-serif";
            Chart.defaults.color = '#64748b';

            const darkTooltip = {
                backgroundColor: '#0f172a',
                titleColor: '#ffffff',
                bodyColor: '#e2e8f0',
                padding: 12,
                cornerRadius: 12,
                boxPadding: 6,
                usePointStyle: true
            };

            // Doughnut Chart: Status Laporan
            const statusCtx = document.getElementById('operatorStatusChart');
            if (statusCtx) {
                new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Menunggu', 'Dalam Proses', 'Selesai'],
                        datasets: [{
                            data: [
                                {{ $stats['menunggu'] ?? 0 }}, 
                                {{ $stats['proses'] ?? 0 }}, 
                                {{ $stats['selesai'] ?? 0 }}
                            ],
                            backgroundColor: ['#f59e0b', '#8b5cf6', '#10b981'],
                            borderWidth: 4, 
                            borderColor: '#ffffff', 
                            borderRadius: 8, 
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true, 
                        maintainAspectRatio: false, 
                        cutout: '75%', 
                        animation: { duration: 1200, easing: 'easeOutQuart' },
                        plugins: { 
                            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }, 
                            tooltip: darkTooltip 
                        }
                    }
                });
            }
        });
    </script>
@endpush