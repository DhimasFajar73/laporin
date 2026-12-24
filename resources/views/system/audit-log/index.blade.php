@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search')
              || request()->filled('action')
              || request()->filled('aksi')
              || request()->filled('module')
              || request()->filled('tabel')
              || request()->filled('role')
              || request()->filled('user_id')
              || request()->filled('id_user')
              || request()->filled('status')
              || request()->filled('start_date')
              || request()->filled('end_date');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';

    $sortUrl = function (string $column) use ($sort, $direction) {
        $query = request()->query();
        $query['sort'] = $column;
        $query['direction'] = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
        unset($query['page']);

        return route('system.audit-log.index', $query);
    };

    $summaryCards = [
        ['label' => 'Total Aktivitas', 'value' => $summary['total'], 'icon' => 'scroll-text', 'color' => 'text-slate-700 bg-slate-100'],
        ['label' => 'Berhasil', 'value' => $summary['berhasil'], 'icon' => 'check-circle-2', 'color' => 'text-emerald-700 bg-emerald-50'],
        ['label' => 'Gagal', 'value' => $summary['gagal'], 'icon' => 'x-circle', 'color' => 'text-red-700 bg-red-50'],
        ['label' => 'Hari Ini', 'value' => $summary['hari_ini'], 'icon' => 'calendar-days', 'color' => 'text-blue-700 bg-blue-50'],
        ['label' => 'Pengguna Aktif', 'value' => $summary['pengguna_aktif'], 'icon' => 'users', 'color' => 'text-violet-700 bg-violet-50'],
    ];
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- HERO --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">
                    <i data-lucide="scroll-text" class="h-3.5 w-3.5"></i>
                    {{ number_format($summary['total']) }} aktivitas sesuai filter
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Audit Log
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Riwayat aktivitas pengguna dan sistem yang tidak dapat diubah, lengkap dengan detail perubahan data.
                </p>
            </div>

            @if($canExport)
                <a href="{{ route('system.audit-log.export', request()->query()) }}" data-reveal
                   class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                    <i data-lucide="download" class="h-4 w-4"></i>
                    <span>Export CSV</span>
                </a>
            @endif
        </div>
    </section>

    {{-- RINGKASAN --}}
    <section class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        @foreach($summaryCards as $item)
            <div class="{{ $card }} flex items-center gap-3 p-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl {{ $item['color'] }}">
                    <i data-lucide="{{ $item['icon'] }}" class="h-5 w-5"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">{{ $item['label'] }}</p>
                    <p class="text-xl font-extrabold text-slate-900">{{ number_format($item['value']) }}</p>
                </div>
            </div>
        @endforeach
    </section>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- FILTER --}}
            <form method="GET" action="{{ route('system.audit-log.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <div class="xl:col-span-2">
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kata Kunci</label>
                        <div class="relative">
                            <i data-lucide="search" class="{{ $ico }}"></i>
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari aksi, modul, deskripsi, pengguna, NIK, objek, IP..." class="{{ $in }} pl-10 pr-4 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aksi</label>
                        <div class="relative">
                            <select name="action" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Aksi</option>
                                @foreach($daftarAksi as $a)
                                    <option value="{{ $a }}" {{ $action === $a ? 'selected' : '' }}>{{ \App\Support\AuditLogPresenter::actionLabel($a) }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Modul</label>
                        <div class="relative">
                            <select name="module" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Modul</option>
                                @foreach($daftarModul as $m)
                                    <option value="{{ $m }}" {{ $module === $m ? 'selected' : '' }}>{{ \App\Support\AuditLogPresenter::moduleLabel($m) }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Role</label>
                        <div class="relative">
                            <select name="role" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Role</option>
                                @foreach($daftarRole as $r)
                                    <option value="{{ $r }}" {{ $role === $r ? 'selected' : '' }}>{{ $r }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pengguna</label>
                        <div class="relative">
                            <select name="user_id" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Pengguna</option>
                                @foreach($daftarUser as $u)
                                    <option value="{{ $u->id_user }}" {{ (string) $userId === (string) $u->id_user ? 'selected' : '' }}>{{ $u->nama_user }}{{ $u->nik ? ' (' . $u->nik . ')' : '' }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
                        <div class="relative">
                            <select name="status" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Status</option>
                                <option value="success" {{ $status === 'success' ? 'selected' : '' }}>Berhasil</option>
                                <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Gagal</option>
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div class="flex items-end gap-2">
                        <div class="min-w-0 flex-1">
                            <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dari</label>
                            <input type="date" name="start_date" value="{{ $startDate }}" class="{{ $in }} px-2 text-xs">
                        </div>
                        <div class="min-w-0 flex-1">
                            <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sampai</label>
                            <input type="date" name="end_date" value="{{ $endDate }}" class="{{ $in }} px-2 text-xs">
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end gap-2">
                    <a href="{{ route('system.audit-log.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i> <span>Reset</span>
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                        <i data-lucide="search" class="h-4 w-4"></i> <span>Terapkan</span>
                    </button>
                </div>
            </form>

            {{-- TABEL --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[1100px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('created_at') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Waktu
                                    @if($sort === 'created_at')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('actor_name') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Pengguna
                                    @if($sort === 'actor_name')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('actor_role') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Role
                                    @if($sort === 'actor_role')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('action') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Aktivitas
                                    @if($sort === 'action')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('module') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Modul
                                    @if($sort === 'module')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }}">Objek</th>
                            <th class="{{ $th }}">
                                <a href="{{ $sortUrl('status') }}" class="inline-flex items-center gap-1 hover:text-slate-800">Status
                                    @if($sort === 'status')<i data-lucide="{{ $direction === 'asc' ? 'arrow-up' : 'arrow-down' }}" class="h-3 w-3"></i>@else<i data-lucide="chevrons-up-down" class="h-3 w-3 opacity-40"></i>@endif
                                </a>
                            </th>
                            <th class="{{ $th }} text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <p class="text-xs font-medium text-slate-800">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
                                    <p class="text-[10px] text-slate-400">#{{ $log->id_log }}</p>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $log->actor_type === 'system' ? 'bg-slate-600' : 'bg-slate-900' }} text-[10px] font-semibold text-brand-300">
                                            {{ strtoupper(substr($log->actorName(), 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-slate-800">{{ $log->actorName() }}</p>
                                            <p class="truncate text-[10px] text-slate-400">{{ $log->user?->nik ?? ($log->actor_type === 'system' ? 'Sistem' : '-') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <span class="text-xs text-slate-600">{{ $log->actorRole() }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                        {{ $log->actionLabel() }}
                                    </span>
                                    @if($log->description)
                                        <p class="mt-1 max-w-[220px] truncate text-[10px] text-slate-400" title="{{ $log->description }}">{{ $log->description }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="text-xs font-medium text-slate-700">{{ $log->moduleLabel() }}</span>
                                    <p class="font-mono text-[10px] text-slate-400">{{ $log->module ?? '-' }}</p>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <p class="max-w-[180px] truncate text-xs text-slate-700" title="{{ $log->subjectLabel() }}">{{ $log->subjectLabel() }}</p>
                                    @if($log->subject_id)
                                        <p class="font-mono text-[10px] text-slate-400">#{{ $log->subject_id }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    @if($log->status === 'failed')
                                        <span class="inline-flex items-center gap-1 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Gagal
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Berhasil
                                        </span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right align-middle">
                                    <button type="button"
                                            onclick="openDetailModal({{ $log->id_log }})"
                                            class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                        <span>Lihat</span>
                                        <i data-lucide="arrow-up-right" class="h-3 w-3"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="scroll-text" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">
                                            @if($hasFilter)
                                                Tidak ditemukan log sesuai filter.
                                            @else
                                                Belum ada log aktivitas.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($logs->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $logs->firstItem() ?? 0 }}</span> sampai <span class="font-semibold text-slate-700">{{ $logs->lastItem() ?? 0 }}</span> dari <span class="font-semibold text-slate-700">{{ $logs->total() }}</span>
                    </p>
                    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2">
                        @if($logs->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-left" class="h-4 w-4"></i></span>
                        @else
                            <a href="{{ $logs->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"><i data-lucide="chevron-left" class="h-4 w-4"></i></a>
                        @endif
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $logs->currentPage() }}" min="1" max="{{ $logs->lastPage() }}" onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $logs->lastPage() }}); }" class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield]">
                            <span class="text-xs text-slate-500">dari {{ $logs->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $logs->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900"><i data-lucide="corner-down-left" class="h-3 w-3"></i></button>
                        </div>
                        @if($logs->hasMorePages())
                            <a href="{{ $logs->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"><i data-lucide="chevron-right" class="h-3 w-3"></i></a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-right" class="h-4 w-4"></i></span>
                        @endif
                    </nav>
                </div>
            @endif

        </div>
    </section>
</div>

{{-- MODAL DETAIL --}}
<div id="modal-detail" class="fixed inset-0 z-[200] hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="w-full max-w-3xl max-h-[90vh] flex flex-col rounded-3xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-slate-100 p-4 sm:p-6">
            <h3 class="font-bold text-slate-900">Detail Audit Log</h3>
            <button onclick="closeDetailModal()" class="rounded-xl p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-4 sm:p-6" id="modal-content">
            <!-- Konten diisi via JS -->
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
    <script>
        function goToPage(page, maxPage) {
            let targetPage = parseInt(page);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > maxPage) targetPage = maxPage;

            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            window.location.href = url.toString();
        }

        function openDetailModal(id) {
            const modal = document.getElementById('modal-detail');
            const content = document.getElementById('modal-content');

            modal.classList.remove('hidden');
            modal.classList.add('flex');
            content.innerHTML = '<p class="text-center text-slate-400">Memuat data...</p>';

            fetch(`/system/audit-log/${id}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
                .then(res => {
                    if (res.status === 403) throw new Error('Anda tidak memiliki akses untuk melihat detail audit log.');
                    if (!res.ok) throw new Error('Gagal memuat data.');
                    return res.json();
                })
                .then(data => {
                    const formatValue = (val) => {
                        if (val === null || val === undefined || val === '') {
                            return '<span class="italic text-slate-400">Kosong</span>';
                        }
                        if (typeof val === 'object') {
                            return `<code class="text-[11px]">${escapeHtml(JSON.stringify(val))}</code>`;
                        }
                        return `<span class="break-words">${escapeHtml(val)}</span>`;
                    };

                    const formatJsonBlock = (val) => {
                        if (val === null || val === undefined || (typeof val === 'object' && Object.keys(val).length === 0)) {
                            return '<p class="text-xs text-slate-400">Tidak ada data.</p>';
                        }
                        return `<pre class="text-[11px] bg-slate-50 p-3 rounded-lg overflow-x-auto">${escapeHtml(JSON.stringify(val, null, 2))}</pre>`;
                    };

                    const statusBadge = data.status === 'failed'
                        ? '<span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">Gagal</span>'
                        : '<span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-semibold text-emerald-700">Berhasil</span>';

                    let changesHtml = '';
                    if (Array.isArray(data.changes) && data.changes.length > 0) {
                        changesHtml = `
                            <div class="overflow-x-auto rounded-xl border border-slate-200">
                                <table class="w-full text-xs">
                                    <thead class="bg-slate-50">
                                        <tr>
                                            <th class="px-3 py-2 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Field</th>
                                            <th class="px-3 py-2 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sebelum</th>
                                            <th class="px-3 py-2 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sesudah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${data.changes.map(change => `
                                            <tr class="border-t border-slate-100 align-top">
                                                <td class="px-3 py-2 font-medium text-slate-700 whitespace-nowrap">${escapeHtml(change.label)}</td>
                                                <td class="px-3 py-2 text-red-700">${formatValue(change.old)}</td>
                                                <td class="px-3 py-2 text-emerald-700">${formatValue(change.new)}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        `;
                    } else {
                        changesHtml = '<p class="text-xs text-slate-400">Tidak ada perubahan field yang tercatat.</p>';
                    }

                    const subjectText = data.subject?.label
                        ? `${escapeHtml(data.subject.label)}${data.subject.id ? ` <span class="font-mono text-slate-400">#${escapeHtml(data.subject.id)}</span>` : ''}`
                        : '-';

                    content.innerHTML = `
                        <div class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">ID Audit</p>
                                    <p class="font-mono font-medium text-slate-900">#${escapeHtml(data.id_log)}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Waktu</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.created_at)}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Pengguna</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.actor?.name ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">NIK</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.actor?.nik ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Role</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.actor?.role ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Tipe Aktor</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.actor?.type_label ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Aksi</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.action_label)} <span class="font-mono text-[10px] text-slate-400">${escapeHtml(data.action)}</span></p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Modul</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.module_label)} <span class="font-mono text-[10px] text-slate-400">${escapeHtml(data.module ?? '-')}</span></p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Objek</p>
                                    <p class="font-medium text-slate-900">${subjectText}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Status</p>
                                    <p>${statusBadge}</p>
                                </div>
                                <div class="sm:col-span-2">
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Deskripsi</p>
                                    <p class="text-slate-700">${escapeHtml(data.description ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">IP Address</p>
                                    <p class="font-mono font-medium text-slate-900">${escapeHtml(data.ip_address ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Browser / User Agent</p>
                                    <p class="text-slate-700 break-all">${escapeHtml(data.user_agent ?? '-')}</p>
                                </div>
                            </div>

                            <div>
                                <p class="text-slate-500 uppercase text-[10px] mb-1.5">Perubahan Data (Before / After)</p>
                                ${changesHtml}
                            </div>

                            <div>
                                <p class="text-slate-500 uppercase text-[10px] mb-1.5">Metadata</p>
                                ${formatJsonBlock(data.metadata)}
                            </div>

                            <details class="rounded-xl border border-slate-200 bg-slate-50/50 p-3">
                                <summary class="cursor-pointer text-xs font-semibold text-slate-600">Nilai Sebelum &amp; Sesudah Mentah</summary>
                                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <p class="text-slate-500 uppercase text-[10px] mb-1">Nilai Sebelum</p>
                                        ${formatJsonBlock(data.old_values)}
                                    </div>
                                    <div>
                                        <p class="text-slate-500 uppercase text-[10px] mb-1">Nilai Sesudah</p>
                                        ${formatJsonBlock(data.new_values)}
                                    </div>
                                </div>
                            </details>
                        </div>
                    `;
                })
                .catch((err) => {
                    content.innerHTML = `<p class="text-center text-red-500">${escapeHtml(err.message || 'Gagal memuat data.')}</p>`;
                });
        }

        function closeDetailModal() {
            const modal = document.getElementById('modal-detail');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        // Tutup modal dengan ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeDetailModal();
        });

        // Tutup modal klik di luar
        document.getElementById('modal-detail').addEventListener('click', function (e) {
            if (e.target === this) closeDetailModal();
        });

        function escapeHtml(str) {
            if (str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }
    </script>
@endpush
