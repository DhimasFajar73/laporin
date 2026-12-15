@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search') 
              || request()->filled('aksi') 
              || request()->filled('tabel')
              || request()->filled('id_user')
              || request()->filled('start_date')
              || request()->filled('end_date');

    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
    $in   = 'w-full rounded-xl border border-slate-200 bg-white py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900';
    $ico  = 'pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $th   = 'px-3 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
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
                    {{ $logs->total() }} aktivitas terekam
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Audit Log
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Riwayat aktivitas pengguna dalam sistem untuk keperluan audit dan keamanan.
                </p>
            </div>
            
            <a href="{{ route('system.audit-log.export', request()->query()) }}" data-reveal
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                <i data-lucide="download" class="h-4 w-4"></i>
                <span>Export CSV</span>
            </a>
        </div>
    </section>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- FILTER --}}
            <form method="GET" action="{{ route('system.audit-log.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                    <div class="xl:col-span-2">
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pencarian</label>
                        <div class="relative">
                            <i data-lucide="search" class="{{ $ico }}"></i>
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari aksi, user, tabel..." class="{{ $in }} pl-10 pr-4 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aksi</label>
                        <div class="relative">
                            <select name="aksi" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Aksi</option>
                                @foreach($daftarAksi as $a)
                                    <option value="{{ $a }}" {{ $aksi === $a ? 'selected' : '' }}>{{ $a }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tabel</label>
                        <div class="relative">
                            <select name="tabel" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua Tabel</option>
                                @foreach($daftarTabel as $t)
                                    <option value="{{ $t }}" {{ $tabel === $t ? 'selected' : '' }}>{{ $t }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">User</label>
                        <div class="relative">
                            <select name="id_user" class="{{ $in }} appearance-none pl-3 pr-8 text-xs">
                                <option value="">Semua User</option>
                                @foreach($daftarUser as $u)
                                    <option value="{{ $u->id_user }}" {{ (string) $userId === (string) $u->id_user ? 'selected' : '' }}>{{ $u->nama_user }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Dari</label>
                            <input type="date" name="start_date" value="{{ $startDate }}" class="{{ $in }} px-3 text-xs">
                        </div>
                        <div class="flex-1">
                            <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Sampai</label>
                            <input type="date" name="end_date" value="{{ $endDate }}" class="{{ $in }} px-3 text-xs">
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
                <table class="table-standard w-full min-w-[900px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">Waktu</th>
                            <th class="{{ $th }}">User</th>
                            <th class="{{ $th }}">Aksi</th>
                            <th class="{{ $th }}">Tabel</th>
                            <th class="{{ $th }}">Record ID</th>
                            <th class="{{ $th }}">IP</th>
                            <th class="{{ $th }} text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <p class="text-xs font-medium text-slate-800">{{ $log->created_at?->format('d M Y H:i:s') }}</p>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-semibold text-brand-300">
                                            {{ strtoupper(substr($log->user?->nama_user ?? 'S', 0, 1)) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-medium text-slate-800">{{ $log->user?->nama_user ?? 'System' }}</p>
                                            <p class="truncate text-[10px] text-slate-400">{{ $log->user?->nik ?? '-' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                        {{ $log->aksi }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="font-mono text-[11px] text-slate-600">{{ $log->tabel ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="font-mono text-[11px] text-slate-600">{{ $log->record_id ?? '-' }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <span class="font-mono text-[11px] text-slate-500">{{ $log->ip_address ?? '-' }}</span>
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
                                <td colspan="7" class="py-14 text-center">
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
                            <a href="{{ $logs->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>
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
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
                .then(res => {
                    if (!res.ok) throw new Error('Gagal memuat');
                    return res.json();
                })
                .then(data => {
                    const formatJSON = (val) => {
                        if (val === null || val === undefined) return '<em class="text-slate-400">null</em>';
                        if (typeof val === 'string') return `<code>${escapeHtml(val)}</code>`;
                        return `<pre class="text-[11px] bg-slate-50 p-3 rounded-lg overflow-x-auto">${escapeHtml(JSON.stringify(val, null, 2))}</pre>`;
                    };

                    content.innerHTML = `
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Waktu</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.created_at)}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">User</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.user?.nama_user ?? 'System')} ${data.user?.nik ? `(${escapeHtml(data.user.nik)})` : ''}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Aksi</p>
                                    <p class="font-medium text-slate-900">${escapeHtml(data.aksi)}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Tabel</p>
                                    <p class="font-mono font-medium text-slate-900">${escapeHtml(data.tabel ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">Record ID</p>
                                    <p class="font-mono font-medium text-slate-900">${escapeHtml(data.record_id ?? '-')}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">IP Address</p>
                                    <p class="font-mono font-medium text-slate-900">${escapeHtml(data.ip_address ?? '-')}</p>
                                </div>
                                <div class="sm:col-span-2">
                                    <p class="text-slate-500 uppercase text-[10px] mb-0.5">User Agent</p>
                                    <p class="text-slate-700 break-all">${escapeHtml(data.user_agent ?? '-')}</p>
                                </div>
                            </div>
                            <div>
                                <p class="text-slate-500 uppercase text-[10px] mb-1">Nilai Sebelum</p>
                                ${formatJSON(data.nilai_sebelum)}
                            </div>
                            <div>
                                <p class="text-slate-500 uppercase text-[10px] mb-1">Nilai Sesudah</p>
                                ${formatJSON(data.nilai_sesudah)}
                            </div>
                        </div>
                    `;
                })
                .catch(() => {
                    content.innerHTML = '<p class="text-center text-red-500">Gagal memuat data.</p>';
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