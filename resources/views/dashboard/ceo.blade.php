@extends('layouts.app')
@section('title', 'Dashboard CEO')
@section('heading', 'Dashboard')
@section('content')
<div class="mb-5 sm:mb-6"><h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama_user }}</h2><p class="text-sm text-slate-500 mt-1">Ringkasan performa pemeliharaan mesin seluruh pabrik.</p></div>

@if(auth()->user()->hasPermission('dashboard.report_stats'))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([['Total Laporan','total_laporan','file-text'],['Bulan Ini','laporan_bulan_ini','calendar'],['Sedang Proses','sedang_proses','activity'],['Selesai','selesai','check-circle-2']] as [$label,$key,$icon])
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition"><div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center mb-3"><i data-lucide="{{ $icon }}" class="w-5 h-5 text-slate-700"></i></div><p class="text-xs font-medium text-slate-500 mb-1">{{ $label }}</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats[$key] ?? 0 }}</p></div>
        @endforeach
    </div>
@endif

@if(auth()->user()->hasPermission('dashboard.report_trend'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5"><div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2"><i data-lucide="trending-up" class="w-5 h-5 text-blue-600"></i><div><h3 class="font-bold text-slate-900">Trend Laporan</h3><p class="text-xs text-slate-500">7 hari terakhir</p></div></div><div class="p-4 sm:p-5"><div style="position:relative;height:280px"><canvas id="trendChart"></canvas></div></div></div>
@endif

@if(auth()->user()->hasPermission('dashboard.report_status'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5"><div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2"><i data-lucide="bar-chart-3" class="w-5 h-5 text-purple-600"></i><div><h3 class="font-bold text-slate-900">Laporan per Status</h3><p class="text-xs text-slate-500">Distribusi laporan berdasarkan status</p></div></div><div class="p-4 sm:p-5"><div style="position:relative;height:320px"><canvas id="statusChart"></canvas></div></div></div>
@endif

@if(auth()->user()->hasAnyPermission(['dashboard.top_machines','dashboard.top_lines']))
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
        @if(auth()->user()->hasPermission('dashboard.top_machines'))
            <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="cpu" class="w-5 h-5 text-red-600"></i>
                    <div>
                        <h3 class="font-bold text-slate-900">Top 5 Mesin Sering Rusak</h3>
                        <p class="text-xs text-slate-500">Berdasarkan jumlah laporan</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="topMachinesChart"></canvas>
                    </div>
                </div>
            </div>
        @endif
        @if(auth()->user()->hasPermission('dashboard.top_lines'))
            <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
                <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
                    <i data-lucide="git-branch" class="w-5 h-5 text-indigo-600"></i>
                    <div>
                        <h3 class="font-bold text-slate-900">Top 5 Line Produksi</h3>
                        <p class="text-xs text-slate-500">Berdasarkan jumlah laporan</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5">
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="topLinesChart"></canvas>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endif

@if(auth()->user()->hasAnyPermission(['dashboard.report_trend','dashboard.report_status','dashboard.top_machines','dashboard.top_lines']))
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Chart Trend Laporan
        const trendCtx = document.getElementById('trendChart');
        if (trendCtx && typeof Chart !== 'undefined') {
            new Chart(trendCtx, {
                type: 'line',
                data: { labels: @json($trendLabels), datasets: [{
                    label: 'Jumlah Laporan', data: @json($trendData),
                    borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)',
                    borderWidth: 3, fill: true, tension: 0.4, pointRadius: 4
                }]},
                options: { responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }

        // 2. Chart Status Laporan
        const statusCtx = document.getElementById('statusChart');
        if (statusCtx && typeof Chart !== 'undefined') {
            new Chart(statusCtx, {
                type: 'bar',
                data: { labels: @json($statusLabels), datasets: [{
                    label: 'Jumlah Laporan', data: @json($statusData),
                    backgroundColor: ['#f59e0b','#3b82f6','#ef4444','#8b5cf6','#6366f1','#f97316','#a855f7','#14b8a6','#fbbf24','#ec4899','#22c55e'],
                    borderRadius: 6
                }]},
                options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }

        // 3. Chart Top 5 Mesin (Horizontal Bar)
        const topMachinesCtx = document.getElementById('topMachinesChart');
        if (topMachinesCtx && typeof Chart !== 'undefined') {
            const machineLabels = {!! json_encode($topMesin->map(fn($item) => $item->mesin?->nama_mesin ?? 'Mesin tidak tersedia')) !!};
            const machineData = {!! json_encode($topMesin->pluck('total')) !!};

            new Chart(topMachinesCtx, {
                type: 'bar',
                data: {
                    labels: machineLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: machineData,
                        backgroundColor: 'rgba(239, 68, 68, 0.8)', // Red
                        borderRadius: 6,
                        barThickness: 20
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: function(context) { return context.parsed.x + ' laporan'; } } }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 } },
                        y: { grid: { display: false } }
                    }
                }
            });
        }

        // 4. Chart Top 5 Line Produksi (Horizontal Bar)
        const topLinesCtx = document.getElementById('topLinesChart');
        if (topLinesCtx && typeof Chart !== 'undefined') {
            const lineLabels = {!! json_encode($topLine->map(fn($item) => $item->line?->nama_line_produksi ?? 'Line tidak tersedia')) !!};
            const lineData = {!! json_encode($topLine->pluck('total')) !!};

            new Chart(topLinesCtx, {
                type: 'bar',
                data: {
                    labels: lineLabels,
                    datasets: [{
                        label: 'Jumlah Laporan',
                        data: lineData,
                        backgroundColor: 'rgba(99, 102, 241, 0.8)', // Indigo
                        borderRadius: 6,
                        barThickness: 20
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: function(context) { return context.parsed.x + ' laporan'; } } }
                    },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: 0, stepSize: 1 } },
                        y: { grid: { display: false } }
                    }
                }
            });
        }
    });
    </script>
@endif
@endsection