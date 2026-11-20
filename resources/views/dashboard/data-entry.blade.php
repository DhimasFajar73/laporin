@extends('layouts.app')

@section('title', 'Dashboard Data Entry')
@section('heading', 'Dashboard')

@section('content')
<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama_user }}</h2>
    <p class="text-sm text-slate-500 mt-1">Kelola data master, user, dan hak akses sistem LaporIN.</p>
</div>

{{-- [BARU] Visualisasi Data / Charts --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5 mb-6">
    {{-- Chart Perbandingan Master Data --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <i data-lucide="bar-chart-3" class="w-5 h-5 text-blue-600"></i>
            <h3 class="font-bold text-slate-900">Perbandingan Data Master</h3>
        </div>
        <div class="p-4 sm:p-5">
            {{-- Style inline memastikan tinggi canvas tidak 0px --}}
            <div style="position: relative; height: 280px; width: 100%;">
                <canvas id="masterChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Chart Status User --}}
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden shadow-sm">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <i data-lucide="pie-chart" class="w-5 h-5 text-emerald-600"></i>
            <h3 class="font-bold text-slate-900">Status Pengguna</h3>
        </div>
        <div class="p-4 sm:p-5 flex justify-center">
            <div style="position: relative; height: 280px; width: 100%; max-width: 350px;">
                <canvas id="userChart"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- Statistik pengguna --}}
@if(auth()->user()->hasPermission('dashboard.user_stats'))
    <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 mb-4 sm:mb-5">
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition"><div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center mb-3"><i data-lucide="users" class="w-5 h-5 text-blue-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">Total User</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_user'] ?? 0 }}</p></div>
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition"><div class="w-10 h-10 rounded-xl bg-emerald-100 flex items-center justify-center mb-3"><i data-lucide="user-check" class="w-5 h-5 text-emerald-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">User Aktif</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['user_aktif'] ?? 0 }}</p></div>
        <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition"><div class="w-10 h-10 rounded-xl bg-red-100 flex items-center justify-center mb-3"><i data-lucide="user-x" class="w-5 h-5 text-red-600"></i></div><p class="text-xs font-medium text-slate-500 mb-1">User Nonaktif</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['user_nonaktif'] ?? 0 }}</p></div>
    </div>
@endif

{{-- Statistik master --}}
@if(auth()->user()->hasAnyPermission(['dashboard.role_stats','dashboard.gedung_stats','dashboard.line_stats','dashboard.machine_stats','dashboard.shift_stats']))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @if(auth()->user()->hasPermission('dashboard.role_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center mb-3"><i data-lucide="shield" class="w-5 h-5 text-purple-600"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">Total Role</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_role'] ?? 0 }}</p>
            </div>
        @endif
        @if(auth()->user()->hasPermission('dashboard.gedung_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-sky-100 flex items-center justify-center mb-3"><i data-lucide="building-2" class="w-5 h-5 text-sky-600"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">Gedung</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_gedung'] ?? 0 }}</p>
            </div>
        @endif
        @if(auth()->user()->hasPermission('dashboard.line_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-indigo-100 flex items-center justify-center mb-3"><i data-lucide="git-branch" class="w-5 h-5 text-indigo-600"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">Line Produksi</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_line'] ?? 0 }}</p>
            </div>
        @endif
        @if(auth()->user()->hasPermission('dashboard.machine_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center mb-3"><i data-lucide="cpu" class="w-5 h-5 text-slate-600"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">Mesin</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_mesin'] ?? 0 }}</p>
            </div>
        @endif
        @if(auth()->user()->hasPermission('dashboard.shift_stats'))
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-amber-100 flex items-center justify-center mb-3"><i data-lucide="clock" class="w-5 h-5 text-amber-600"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">Shift</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total_shift'] ?? 0 }}</p>
            </div>
        @endif
    </div>
@endif

{{-- Aksi cepat --}}
@if(auth()->user()->hasAnyPermission(['user.create','gedung.create','line.create','shift.create']))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2"><i data-lucide="zap" class="w-5 h-5"></i><h3 class="font-bold text-slate-900">Aksi Cepat</h3></div>
        <div class="p-4 sm:p-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
            @if(auth()->user()->hasPermission('user.create'))
                <a href="{{ route('master.users.create') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-slate-200 hover:bg-slate-50"><i data-lucide="user-plus" class="w-6 h-6"></i><span class="text-xs font-semibold">Tambah User</span></a>
            @endif
            @if(auth()->user()->hasPermission('gedung.create'))
                <a href="{{ route('master.gedung.create') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-slate-200 hover:bg-slate-50"><i data-lucide="building-2" class="w-6 h-6"></i><span class="text-xs font-semibold">Tambah Gedung</span></a>
            @endif
            @if(auth()->user()->hasPermission('line.create'))
                <a href="{{ route('master.line.create') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-slate-200 hover:bg-slate-50"><i data-lucide="git-branch" class="w-6 h-6"></i><span class="text-xs font-semibold">Tambah Line</span></a>
            @endif
            @if(auth()->user()->hasPermission('shift.create'))
                <a href="{{ route('master.shifts.create') }}" class="flex flex-col items-center gap-2 p-4 rounded-xl border border-slate-200 hover:bg-slate-50"><i data-lucide="clock" class="w-6 h-6"></i><span class="text-xs font-semibold">Tambah Shift</span></a>
            @endif
        </div>
    </div>
@endif

{{-- Pengguna per role (REVISI: Ditambahkan Chart) --}}
@if(auth()->user()->hasPermission('dashboard.users_per_role'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
            <i data-lucide="pie-chart" class="w-5 h-5 text-purple-600"></i>
            <h3 class="font-bold text-slate-900">User per Role</h3>
        </div>
        <div class="p-4 sm:p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                
                <!-- Kolom Kiri: List Progress Bar -->
                <div class="space-y-3">
                    @forelse($userPerRole as $role)
                        @php $total = $userPerRole->sum('users_count') ?: 1; $persen = round(($role->users_count / $total) * 100); @endphp
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-sm font-medium text-slate-700">{{ $role->nama_role }}</span>
                                <span class="text-xs text-slate-500"><strong>{{ $role->users_count }}</strong> user</span>
                            </div>
                            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-slate-900 to-slate-700" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @empty 
                        <p class="text-sm text-slate-400 text-center py-4">Belum ada role.</p> 
                    @endforelse
                </div>

                <!-- Kolom Kanan: Chart -->
                <div class="relative w-full flex justify-center" style="height: 280px;">
                    <canvas id="roleChart"></canvas>
                </div>

            </div>
        </div>
    </div>
@endif

{{-- User terbaru --}}
@if(auth()->user()->hasPermission('dashboard.recent_users'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2"><i data-lucide="user-plus" class="w-5 h-5 text-emerald-600"></i><div><h3 class="font-bold text-slate-900">User Baru</h3><p class="text-xs text-slate-500">5 user terbaru dalam 7 hari terakhir</p></div></div>
        <div class="p-4 sm:p-5">
            @forelse($userBaru as $u)
                <div class="flex items-center gap-3 py-3 {{ !$loop->last ? 'border-b border-slate-100' : '' }}">
                    <div class="w-10 h-10 rounded-lg bg-slate-900 flex items-center justify-center text-white font-semibold text-sm shrink-0">{{ strtoupper(substr($u->nama_user, 0, 1)) }}</div>
                    <div class="flex-1 min-w-0"><p class="text-sm font-semibold text-slate-900 truncate">{{ $u->nama_user }}</p><p class="text-xs text-slate-500 truncate">{{ $u->nik }} · {{ $u->role?->nama_role ?? '-' }}</p></div>
                    <div class="text-[10px] text-slate-400 shrink-0 whitespace-nowrap">{{ $u->created_at?->diffForHumans() }}</div>
                </div>
            @empty <div class="py-8 text-center text-sm text-slate-400">Belum ada user baru dalam 7 hari terakhir.</div> @endforelse
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Pastikan Chart.js sudah dimuat oleh Vite
        if (typeof Chart === 'undefined') {
            console.error('Chart.js belum dimuat! Periksa resources/js/app.js dan jalankan npm run dev');
            return;
        }

        // --- Chart 1: Perbandingan Data Master ---
        const masterCtx = document.getElementById('masterChart');
        if (masterCtx) {
            new Chart(masterCtx, {
                type: 'bar',
                data: {
                    labels: ['Role', 'Gedung', 'Line', 'Mesin', 'Shift'],
                    datasets: [{
                        label: 'Jumlah',
                        data: [
                            {{ $stats['total_role'] ?? 0 }},
                            {{ $stats['total_gedung'] ?? 0 }},
                            {{ $stats['total_line'] ?? 0 }},
                            {{ $stats['total_mesin'] ?? 0 }},
                            {{ $stats['total_shift'] ?? 0 }}
                        ],
                        backgroundColor: [
                            'rgba(147, 51, 234, 0.8)',
                            'rgba(14, 165, 233, 0.8)',
                            'rgba(99, 102, 241, 0.8)',
                            'rgba(100, 116, 139, 0.8)',
                            'rgba(245, 158, 11, 0.8)'
                        ],
                        borderRadius: 6,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                }
            });
        }

        // --- Chart 2: Status Pengguna (Aktif vs Nonaktif) ---
        const userCtx = document.getElementById('userChart');
        if (userCtx) {
            new Chart(userCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Aktif', 'Nonaktif'],
                    datasets: [{
                        data: [
                            {{ $stats['user_aktif'] ?? 0 }},
                            {{ $stats['user_nonaktif'] ?? 0 }}
                        ],
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.8)',
                            'rgba(239, 68, 68, 0.8)'
                        ],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
                    }
                }
            });
        }

        // --- Chart 3: User per Role (REVISI) ---
        const roleCtx = document.getElementById('roleChart');
        if (roleCtx) {
            // Mengambil data dari Laravel Collection ($userPerRole) untuk di-pass ke Javascript
            const roleLabels = {!! json_encode($userPerRole->pluck('nama_role')) !!};
            const roleData = {!! json_encode($userPerRole->pluck('users_count')) !!};

            new Chart(roleCtx, {
                type: 'doughnut',
                data: {
                    labels: roleLabels,
                    datasets: [{
                        data: roleData,
                        backgroundColor: [
                            'rgba(16, 185, 129, 0.8)',  // Emerald
                            'rgba(59, 130, 246, 0.8)',  // Blue
                            'rgba(245, 158, 11, 0.8)',  // Amber
                            'rgba(139, 92, 246, 0.8)',  // Violet
                            'rgba(236, 72, 153, 0.8)',  // Pink
                            'rgba(100, 116, 139, 0.8)', // Slate
                            'rgba(14, 165, 233, 0.8)'   // Sky
                        ],
                        borderWidth: 2,
                        borderColor: '#ffffff',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%', // Membuat lubang di tengah (Doughnut)
                    plugins: {
                        legend: { 
                            position: 'right', // Posisi legenda di kanan
                            labels: { 
                                usePointStyle: true, 
                                padding: 15, 
                                boxWidth: 10,
                                font: { size: 12 }
                            } 
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) { label += ': '; }
                                    label += context.parsed + ' user';
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        }
    });
</script>
@endpush