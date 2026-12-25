@extends('layouts.app')

@php
    use App\Support\Formatter;

    $user = auth()->user();
    $can = fn (string $permission) => $user->hasPermission($permission);
    $namaDepan = \Illuminate\Support\Str::before(trim($user->nama_user), ' ');
@endphp

@section('title', 'Dashboard')
@section('heading', 'Halo, ' . $namaDepan)
@section('subheading', $scopeLabel)
@section('bare_content', '1')

@section('content')
@php
    // ---------- Tujuan tautan sesuai izin ----------
    $reportDetailRoute = match (true) {
        $can('laporan.verify'), $can('laporan.final_verify') => 'leader.laporan.show',
        $can('laporan.queue'), $can('laporan.repair') => 'teknisi.laporan.show',
        $can('dashboard.analytics') => 'ceo.laporan.show',
        $can('laporan.history') => 'laporan.show',
        default => null,
    };
    $reportListRoute = match (true) {
        $can('dashboard.analytics') => 'ceo.laporan.index',
        $can('laporan.history') => 'laporan.index',
        $can('laporan.verify') => 'leader.laporan.index',
        $can('laporan.queue') => 'teknisi.laporan.index',
        default => null,
    };

    // ---------- Aksi cepat ----------
    $quickActions = collect([
        ['laporan.create', 'laporan.create', 'Buat Laporan', 'file-plus', 'green'],
        ['operator.checkin', 'operator.checkin.index', 'Check In Shift', 'fingerprint', 'sky'],
        ['operator.machine_data', 'operator.machine-data.index', 'Data Mesin per Jam', 'clipboard-text', 'indigo'],
        ['laporan.verify', 'leader.laporan.index', 'Verifikasi Laporan', 'shield-check', 'amber'],
        ['laporan.verify', 'leader.laporan.history', 'Riwayat Verifikasi', 'clock-counter-clockwise', 'blue'],
        ['laporan.queue', 'teknisi.laporan.index', 'Antrean Teknisi', 'list-checks', 'violet'],
        ['laporan.history', 'laporan.index', 'Riwayat Laporan', 'clock-counter-clockwise', 'blue'],
        ['mesin.create', 'mesin.create', 'Tambah Mesin', 'plus', 'green'],
        ['mesin.read', 'mesin.index', 'Daftar Mesin', 'cpu', 'blue'],
        ['user.create', 'master.users.create', 'Tambah User', 'user-plus', 'blue'],
        ['role.create', 'master.roles.create', 'Tambah Role', 'shield-plus', 'violet'],
        ['gedung.create', 'master.gedung.create', 'Tambah Gedung', 'buildings', 'sky'],
        ['line.create', 'master.line.create', 'Tambah Line', 'factory', 'indigo'],
        ['shift.create', 'master.shifts.create', 'Tambah Shift', 'clock', 'amber'],
    ])->filter(fn ($action) => $can($action[0]))->map(fn ($action) => array_slice($action, 1))->values()->all();

    // Leader: di bawah. Teknisi: di samping antrean. Lainnya: paling atas.
    $quickPosition = match (true) {
        $quickActions === [] => null,
        $leaderExtras !== null => 'bottom',
        $technicianQueue !== null => 'side',
        default => 'top',
    };

    // ---------- Data grafik donat ----------
    $bulanIni = now()->locale('id')->isoFormat('MMMM YYYY');
    $rentang = \Carbon\Carbon::parse($startDate)->locale('id')->isoFormat('D MMM YYYY')
        . ' sampai ' . \Carbon\Carbon::parse($endDate)->locale('id')->isoFormat('D MMM YYYY');

    $proporsi = null;
    if ($reportSummary && !$canReportStatus) {
        $bulan = $reportSummary['bulan'];
        $proporsi = [
            'title' => $can('operator.checkin') ? 'Proporsi laporan Anda' : 'Proporsi laporan',
            'sub' => "{$bulanIni}, total {$bulan['total']} laporan",
            'icon' => 'chart-pie-slice',
            'tone' => 'violet',
            'items' => array_values(array_filter([
                ['Menunggu', $bulan['menunggu'], '#f59e0b'],
                ['Sedang proses', $bulan['proses'], '#8b5cf6'],
                $bulan['ditolak'] ? ['Ditolak', $bulan['ditolak'], '#ef4444'] : null,
                ['Selesai', $bulan['selesai'], '#10b981'],
            ])),
        ];
    }

    $kondisi = $machineStats ? [
        'title' => 'Kondisi mesin',
        'sub' => "Total: {$machineStats['total_mesin']} mesin",
        'icon' => 'cpu',
        'tone' => 'red',
        'items' => [
            ['Baik', $machineStats['mesin_baik'], '#10b981'],
            ['Rusak ringan', $machineStats['mesin_rusak_ringan'], '#f59e0b'],
            ['Rusak berat', $machineStats['mesin_rusak_berat'], '#ef4444'],
            ['Maintenance', $machineStats['mesin_maintenance'], '#6366f1'],
        ],
    ] : null;

    $showRoles = !$isLeader && $can('dashboard.users_per_role');
    $showRecentUsers = !$isLeader && $can('dashboard.recent_users');
    $showAttention = $machineStats && $can('dashboard.machines_attention');
    $kritis = fn (int $n) => $n ? "{$n} laporan kritis" : 'Tidak ada yang kritis';
@endphp

<div class="dash">

    {{-- ============ KARTU ANGKA ============ --}}
    <section class="d-stats" aria-label="Ringkasan">

        {{-- Kartu utama: hal pertama yang perlu ditindaklanjuti peran ini --}}
        @if($operatorShift)
            @switch($operatorShift['state'])
                @case('aktif')
                    <x-hot-card title="Anda sudah check in" :value="Formatter::durasi($operatorShift['sisa_menit'])"
                                :note="'Sisa shift ' . $operatorShift['shift']" :shift-end="$operatorShift['selesai']->toIso8601String()"
                                :cta="$can('operator.machine_data') ? 'Isi data mesin' : null" :href="route('operator.machine-data.index')" />
                    @break
                @case('lewat')
                    <x-hot-card title="Shift sudah selesai" :value="$operatorShift['selesai']->format('H:i')"
                                :note="'Shift ' . $operatorShift['shift'] . ' berakhir, silakan check out'"
                                cta="Check out" :href="route('operator.checkin.index')" />
                    @break
                @case('buka')
                    <x-hot-card title="Anda belum check in" :value="$operatorShift['mulai']->format('H:i')"
                                :note="'Shift ' . $operatorShift['shift'] . ', check in sampai ' . $operatorShift['ditutup']->format('H:i')"
                                cta="Check in" :href="route('operator.checkin.index')" />
                    @break
                @case('jadwal')
                    <x-hot-card title="Shift berikutnya" :value="$operatorShift['mulai']->format('H:i')"
                                :note="'Shift ' . $operatorShift['shift'] . ', ' . $operatorShift['mulai']->locale('id')->isoFormat('dddd D MMMM')"
                                cta="Lihat jadwal" :href="route('shift-rotation.saya')" />
                    @break
                @default
                    <x-hot-card title="Jadwal shift" value="-" note="Belum ada jadwal dalam 7 hari ke depan"
                                cta="Lihat jadwal" :href="route('shift-rotation.saya')" />
            @endswitch
        @elseif($leaderExtras)
            <x-hot-card title="Menunggu verifikasi Anda" :value="$leaderExtras->verification->total"
                        :note="$kritis($leaderExtras->verification->kritis)"
                        :cta="$can('laporan.verify') ? 'Verifikasi laporan' : null" :href="route('leader.laporan.index')" />
        @elseif($technicianQueue)
            <x-hot-card title="Siap Anda ambil" :value="$technicianQueue->total" :note="$kritis($technicianQueue->kritis)"
                        cta="Buka antrean" :href="route('teknisi.laporan.index')" />
        @elseif($reportSummary)
            <x-hot-card title="Laporan aktif" :value="$reportSummary['aktif']" :note="$kritis($reportSummary['aktif_kritis'])"
                        :cta="$can('dashboard.analytics') ? 'Buka analitik' : null" :href="route('ceo.laporan.index')" />
        @elseif($userStats)
            <x-hot-card title="Total pengguna" :value="$userStats['total_user']"
                        :note="$userStats['user_aktif'] . ' aktif, ' . $userStats['user_nonaktif'] . ' nonaktif'"
                        :cta="$can('user.create') ? 'Tambah user' : null" :href="route('master.users.create')" />
        @elseif($machineStats)
            <x-hot-card title="Mesin perlu perhatian" :value="$machineStats['mesin_rusak']"
                        :note="$machineStats['mesin_rusak_berat'] . ' rusak berat'"
                        :cta="$can('mesin.read') ? 'Lihat mesin' : null" :href="route('mesin.index')" />
        @endif

        @if($reportSummary)
            <x-stat-card label="Laporan bulan ini" :value="$reportSummary['bulan']['total']" :note="$bulanIni" icon="file-text" tone="blue" />
            <x-stat-card label="Sedang proses" :value="$reportSummary['proses']" note="Kondisi saat ini" icon="wrench" tone="violet" />
            <x-stat-card label="Selesai" :value="$reportSummary['bulan']['selesai']" note="Dari laporan bulan ini" icon="check-circle" tone="green"
                         :lencana="$reportSummary['bulan']['total'] ? round($reportSummary['bulan']['selesai'] / $reportSummary['bulan']['total'] * 100) . '%' : null" />
        @elseif($totalGedung !== null || $totalLine !== null || $totalShift !== null)
            @if($totalGedung !== null)
                <x-stat-card label="Gedung" :value="$totalGedung" note="Terdaftar" icon="buildings" tone="sky" />
            @endif
            @if($totalLine !== null)
                <x-stat-card label="Line produksi" :value="$totalLine" note="Terdaftar" icon="factory" tone="indigo"
                             :lencana="$totalGedung !== null ? 'Di ' . $totalGedung . ' gedung' : null" />
            @endif
            @if($totalShift !== null)
                <x-stat-card label="Shift kerja" :value="$totalShift" note="Terdaftar" icon="clock" tone="amber" />
            @endif
        @elseif($machineStats)
            <x-stat-card label="Total mesin" :value="$machineStats['total_mesin']" :note="$scopeLabel" icon="cpu" tone="blue" />
            <x-stat-card label="Kondisi baik" :value="$machineStats['mesin_baik']"
                         note="Dari semua mesin" icon="check-circle" tone="green"
                         :lencana="round($machineStats['mesin_baik'] / max(1, $machineStats['total_mesin']) * 100) . '%'" />
            <x-stat-card label="Maintenance" :value="$machineStats['mesin_maintenance']" note="Sedang dikerjakan" icon="wrench" tone="indigo" />
        @endif
    </section>

    <div class="d-grid">

        @if($quickPosition === 'top')
            @include('dashboard.partials.quick', ['actions' => $quickActions, 'class' => 'full'])
        @endif

        {{-- ============ TREN DAN STATUS (sesuai rentang tanggal) ============ --}}
        @if($canReportTrend)
            @include('dashboard.partials.line', [
                'title' => 'Tren laporan',
                'sub' => array_sum($trendData) . ' laporan masuk dalam ' . count($trendData) . ' hari',
                'kata' => 'laporan masuk',
                'label' => 'Laporan masuk',
                'labels' => $trendLabels,
                'values' => $trendData,
                'filter' => [$startDate, $endDate],
                'class' => $canReportStatus ? '' : 'full',
            ])
        @endif
        @if($canReportStatus)
            @include('dashboard.partials.donut', [
                'title' => 'Laporan per status',
                'sub' => $rentang,
                'icon' => 'chart-pie-slice',
                'tone' => 'violet',
                'items' => array_map(null, $statusLabels, $statusData, $statusColors),
                'class' => $canReportTrend ? '' : 'full',
            ])
        @endif

        {{-- ============ AKTIVITAS LEADER ============ --}}
        @if($leaderExtras)
            @include('dashboard.partials.line', [
                'title' => 'Aktivitas verifikasi Anda',
                'sub' => $leaderExtras->totalWeek . ' laporan diverifikasi dalam 7 hari',
                'kata' => 'laporan diverifikasi',
                'label' => 'Diverifikasi',
                'labels' => $leaderExtras->weeklyActivity->pluck('label')->all(),
                'values' => $leaderExtras->weeklyActivity->pluck('count')->all(),
                'class' => $proporsi ? '' : 'full',
            ])
            @if($proporsi)
                @include('dashboard.partials.donut', $proporsi)
            @endif
        @endif

        {{-- ============ PERINGKAT ============ --}}
        @if($canTopMachines)
            @include('dashboard.partials.bars', [
                'title' => 'Mesin dengan laporan terbanyak',
                'sub' => $rentang,
                'color' => '#84cc16',
                'items' => $topMachines->map(fn ($item) => [$item->mesin?->nama_mesin ?? 'Mesin tidak tersedia', (int) $item->total])->all(),
                'class' => $canTopLines ? '' : 'full',
            ])
        @endif
        @if($canTopLines)
            @include('dashboard.partials.bars', [
                'title' => 'Laporan per line',
                'sub' => $rentang,
                'color' => '#0f172a',
                'items' => $topLines->map(fn ($item) => [$item->line?->nama_line_produksi ?? 'Line tidak tersedia', (int) $item->total])->all(),
                'class' => $canTopMachines ? '' : 'full',
            ])
        @endif

        {{-- ============ LAPORAN TERBARU ============ --}}
        @php $proporsiDiSini = $proporsi && !$leaderExtras; @endphp
        @if($canRecentReports)
            <section class="d-card {{ $leaderExtras || $proporsiDiSini ? '' : 'full' }}">
                <div class="d-head">
                    <h2>{{ $can('operator.checkin') ? 'Laporan Anda' : 'Laporan terbaru' }}</h2>
                    @if($reportListRoute)<a class="d-link" href="{{ route($reportListRoute) }}">Lihat semua</a>@endif
                </div>
                @if($recentReports->isEmpty())
                    <p class="d-empty">Belum ada laporan dalam cakupan akses Anda.</p>
                @else
                    <ul class="d-rows">
                        @foreach($recentReports->take(6) as $report)
                            @php
                                $isKritis = $report->tingkat_urgensi === 'kritis';
                                // Tidak semua laporan di cakupan line boleh dibuka, mis. tiket milik teknisi lain.
                                $bisaDibuka = $reportDetailRoute && $user->can('view', $report);
                            @endphp
                            <li>
                                <{{ $bisaDibuka ? 'a' : 'div' }} class="row" @if($bisaDibuka) href="{{ route($reportDetailRoute, $report) }}" @endif>
                                    <span class="d-ic {{ ['kritis' => 'red', 'tinggi' => 'orange', 'sedang' => 'amber', 'rendah' => 'green'][$report->tingkat_urgensi] ?? 'blue' }}">
                                        <x-ph :name="$isKritis ? 'warning' : 'wrench'" weight="duotone" />
                                    </span>
                                    <span>
                                        <b>{{ $report->deskripsi_kerusakan }}</b>
                                        <small>{{ $report->nomor_tiket }}, {{ $report->mesin?->nama_mesin ?? '-' }}, {{ $report->line?->nama_line_produksi ?? '-' }}, {{ $report->tanggal_lapor?->diffForHumans() }}</small>
                                    </span>
                                    <x-status-tag :badge="Formatter::urgensiBadge($report->tingkat_urgensi)" :dot="false" />
                                    <x-status-tag :badge="Formatter::statusLaporanBadge($report->status_laporan)" />
                                </{{ $bisaDibuka ? 'a' : 'div' }}>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
        @if($proporsiDiSini)
            @include('dashboard.partials.donut', $proporsi + ['class' => $canRecentReports ? '' : 'full'])
        @endif
        @if($leaderExtras)
            @php $menit = $leaderExtras->avgVerifyMinutes; @endphp
            <div class="d-col">
                @include('dashboard.partials.mini-reports', [
                    'title' => 'Perlu segera diverifikasi',
                    'sub' => 'Urgensi kritis dan tinggi',
                    'reports' => $leaderExtras->verification->items,
                    'empty' => 'Tidak ada laporan kritis atau tinggi yang menunggu.',
                    'href' => route('leader.laporan.index', ['sort' => 'urgency']),
                    'detailRoute' => 'leader.laporan.show',
                ])
                <section class="d-card">
                    <div class="d-head"><h2>Waktu verifikasi</h2></div>
                    @if($menit === null)
                        <p class="d-big">Belum ada verifikasi minggu ini.</p>
                    @else
                        <p class="d-big"><b>{{ Formatter::durasi(max(0, (int) round($menit))) }}</b>rata-rata</p>
                    @endif
                    <p class="d-note">Dari laporan masuk sampai verifikasi awal, minggu ini.</p>
                </section>
            </div>
        @endif

        {{-- ============ ANTREAN TEKNISI ============ --}}
        @if($technicianQueue)
            <div class="d-col {{ $quickPosition === 'side' ? '' : 'full' }}">
                @include('dashboard.partials.mini-reports', [
                    'title' => 'Antrean',
                    'sub' => 'Sudah disetujui leader, line Anda didahulukan',
                    'reports' => $technicianQueue->items,
                    'empty' => 'Antrean kosong. Laporan baru muncul setelah disetujui leader.',
                    'href' => route('teknisi.laporan.index'),
                    'detailRoute' => 'teknisi.laporan.show',
                ])
            </div>
            @if($quickPosition === 'side')
                @include('dashboard.partials.quick', ['actions' => $quickActions])
            @endif
        @endif

        {{-- ============ PENGGUNA ============ --}}
        @if($showRoles)
            @php
                $totalPengguna = $userPerRole->sum('users_count');
                $perRole = $userPerRole->map(fn ($role) => [$role->nama_role, $role->users_count, Formatter::roleBadge($role->nama_role)['hex']])->all();
            @endphp
            <section class="d-card {{ $userStats ? '' : 'full' }}">
                <div class="d-head">
                    <div><h2>User per role</h2><p>Distribusi pengguna untuk setiap role</p></div>
                    <span class="d-ic violet"><x-ph name="chart-pie-slice" weight="duotone" /></span>
                </div>
                <div class="d-split">
                    <ul class="d-share">
                        @foreach($perRole as [$label, $value, $color])
                            @php $persen = round($value / max(1, $totalPengguna) * 100); @endphp
                            <li>
                                <p><i style="background:{{ $color }}"></i>{{ $label }}<span><b>{{ $value }}</b> user, {{ $persen }}%</span></p>
                                <div><i style="width:{{ $persen }}%;background:{{ $color }}"></i></div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="d-donut">
                        <div role="img" aria-label="User per role, rincian ada di daftar" data-chart="donut"
                                data-labels="{{ json_encode(array_column($perRole, 0)) }}"
                                data-values="{{ json_encode(array_column($perRole, 1)) }}"
                                data-colors="{{ json_encode(array_column($perRole, 2)) }}"></div>
                        <div><b>{{ $totalPengguna }}</b><span>Total</span></div>
                    </div>
                </div>
            </section>
        @endif
        @if($userStats)
            @include('dashboard.partials.donut', [
                'title' => 'Status pengguna',
                'sub' => "Total: {$userStats['total_user']} user",
                'icon' => 'users-three',
                'tone' => 'green',
                'items' => [['Aktif', $userStats['user_aktif'], '#10b981'], ['Nonaktif', $userStats['user_nonaktif'], '#ef4444']],
                'class' => $showRoles ? '' : 'full',
            ])
        @endif
        @if($showRecentUsers)
            <section class="d-card {{ $kondisi && !$showAttention ? '' : 'full' }}">
                <div class="d-head">
                    <div><h2>User baru</h2><p>Dalam 7 hari terakhir</p></div>
                    @if($can('user.read'))<a class="d-link" href="{{ route('master.users.index') }}">Lihat semua</a>@endif
                </div>
                @if($recentUsers->isEmpty())
                    <p class="d-empty">Belum ada user baru dalam 7 hari terakhir.</p>
                @else
                    <ul class="d-people">
                        @foreach($recentUsers as $recentUser)
                            <li>
                                <span class="d-av">{{ \App\Helpers\AvatarHelper::initials($recentUser->nama_user) }}</span>
                                <span><b>{{ $recentUser->nama_user }}</b><small>{{ $recentUser->nik }}, {{ $recentUser->created_at?->diffForHumans() }}</small></span>
                                <x-status-tag :badge="Formatter::roleBadge($recentUser->role?->nama_role)" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- ============ MESIN ============ --}}
        @if($showAttention)
            <section class="d-card">
                <div class="d-head">
                    <h2>Mesin perlu perhatian</h2>
                    @if($can('mesin.read'))<a class="d-link" href="{{ route('mesin.index') }}">Lihat semua</a>@endif
                </div>
                @if($machinesAttention->isEmpty())
                    <p class="d-empty">Tidak ada mesin rusak saat ini.</p>
                @else
                    <ul class="d-rows m">
                        @foreach($machinesAttention as $machine)
                            <li>
                                <{{ $can('mesin.read') ? 'a' : 'div' }} class="row" @if($can('mesin.read')) href="{{ route('mesin.riwayat.show', $machine) }}" @endif>
                                    <span class="d-ic {{ $machine->kondisi_mesin === 'rusak_berat' ? 'red' : 'amber' }}"><x-ph name="cpu" weight="duotone" /></span>
                                    <span><b>{{ $machine->kode_mesin }}</b><small>{{ $machine->nama_mesin }}, {{ $machine->line?->nama_line_produksi ?? '-' }}, {{ $machine->line?->gedung?->nama_gedung ?? '-' }}</small></span>
                                    <x-status-tag :badge="Formatter::kondisiMesinBadge($machine->kondisi_mesin)" :dot="false" />
                                </{{ $can('mesin.read') ? 'a' : 'div' }}>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
        @if($kondisi)
            @include('dashboard.partials.donut', $kondisi + ['class' => $showAttention || $showRecentUsers ? '' : 'full'])
        @endif

        @if($quickPosition === 'bottom')
            @include('dashboard.partials.quick', ['actions' => $quickActions, 'class' => 'full'])
        @endif
    </div>
</div>
@endsection
