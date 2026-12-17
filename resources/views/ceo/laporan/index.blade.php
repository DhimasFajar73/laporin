@extends('layouts.app')

@section('title', 'Laporan & Analitik')
@section('heading', 'Laporan & Analitik')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $hasFilter = request()->filled('search') || request()->filled('periode') || request()->filled('id_gedung') || request()->filled('id_line_produksi') || request()->filled('status') || request()->filled('urgensi');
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
                    <i data-lucide="bar-chart-3" class="h-3.5 w-3.5"></i>
                    Analitik Keseluruhan
                </div>
                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Laporan & Analitik
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Analisis seluruh laporan kerusakan mesin di pabrik.
                </p>
            </div>
            
            <a href="{{ route('ceo.laporan.history') }}" data-reveal
               class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                <i data-lucide="archive" class="h-4 w-4"></i>
                <span>Lihat Arsip</span>
            </a>
        </div>
    </section>

    {{-- STAT CARDS --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
        @foreach([
            ['label' => 'Total Laporan', 'value' => $stats['total'] ?? 0, 'icon' => 'file-text', 'bg' => 'bg-blue-100', 'color' => 'text-blue-600'],
            ['label' => 'Sedang Proses', 'value' => $stats['proses'] ?? 0, 'icon' => 'activity', 'bg' => 'bg-purple-100', 'color' => 'text-purple-600'],
            ['label' => 'Selesai', 'value' => $stats['selesai'] ?? 0, 'icon' => 'check-circle-2', 'bg' => 'bg-emerald-100', 'color' => 'text-emerald-600'],
            ['label' => 'Ditolak', 'value' => $stats['ditolak'] ?? 0, 'icon' => 'x-circle', 'bg' => 'bg-red-100', 'color' => 'text-red-600'],
        ] as $stat)
            <div data-reveal class="group rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg sm:p-5">
                <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-2xl {{ $stat['bg'] }} transition group-hover:scale-110">
                    <i data-lucide="{{ $stat['icon'] }}" class="h-5 w-5 {{ $stat['color'] }}"></i>
                </div>
                <p class="mb-1 text-xs font-medium text-slate-500">{{ $stat['label'] }}</p>
                <p data-count="{{ $stat['value'] }}" class="text-2xl font-bold tabular-nums text-slate-900 sm:text-3xl">{{ $stat['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- MAIN CARD --}}
    <section class="{{ $card }}">
        <div class="p-4 sm:p-6">

            {{-- FILTER --}}
            <form method="GET" action="{{ route('ceo.laporan.index') }}" class="mb-5 rounded-2xl border border-slate-200 bg-slate-50/50 p-3">
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:items-end">
                    
                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Periode</label>
                        <div class="relative">
                            <i data-lucide="calendar" class="{{ $ico }}"></i>
                            <select name="periode" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="hari" {{ $periode === 'hari' ? 'selected' : '' }}>Hari Ini</option>
                                <option value="minggu" {{ $periode === 'minggu' ? 'selected' : '' }}>Minggu Ini</option>
                                <option value="bulan" {{ $periode === 'bulan' ? 'selected' : '' }}>Bulan Ini</option>
                                <option value="tahun" {{ $periode === 'tahun' ? 'selected' : '' }}>Tahun Ini</option>
                                <option value="all" {{ $periode === 'all' ? 'selected' : '' }}>Semua</option>
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Gedung</label>
                        <div class="relative">
                            <i data-lucide="building-2" class="{{ $ico }}"></i>
                            <select name="id_gedung" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Gedung</option>
                                @foreach($gedungs as $g)
                                    <option value="{{ $g->id_gedung }}" {{ (string) $idGedung === (string) $g->id_gedung ? 'selected' : '' }}>{{ $g->nama_gedung }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line Produksi</label>
                        <div class="relative">
                            <i data-lucide="git-branch" class="{{ $ico }}"></i>
                            <select name="id_line_produksi" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Line</option>
                                @foreach($lines as $l)
                                    <option value="{{ $l->id_line_produksi }}" {{ (string) $idLine === (string) $l->id_line_produksi ? 'selected' : '' }}>{{ $l->nama_line_produksi }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</label>
                        <div class="relative">
                            <i data-lucide="activity" class="{{ $ico }}"></i>
                            <select name="status" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Status</option>
                                @foreach(config('laporin.report_statuses', []) as $key => $label)
                                    <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Urgensi</label>
                        <div class="relative">
                            <i data-lucide="alert-circle" class="{{ $ico }}"></i>
                            <select name="urgensi" class="{{ $in }} appearance-none pl-10 pr-10 text-xs">
                                <option value="">Semua Urgensi</option>
                                @foreach(config('laporin.urgencies', []) as $key => $label)
                                    <option value="{{ $key }}" {{ $urgensi === $key ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pencarian</label>
                        <div class="relative">
                            <i data-lucide="search" class="{{ $ico }}"></i>
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari tiket, mesin, produk..." class="{{ $in }} pl-10 pr-4 text-xs">
                        </div>
                    </div>
                </div>

                <div class="mt-3 flex items-center justify-end gap-2">
                    <a href="{{ route('ceo.laporan.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-100">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i> <span>Reset</span>
                    </a>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                        <i data-lucide="search" class="h-4 w-4"></i> <span>Terapkan Filter</span>
                    </button>
                </div>
            </form>

            {{-- TABLE HEADER & EXPORT --}}
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-bold text-slate-900">Daftar Laporan</h3>
                    <p class="text-xs text-slate-500">Menampilkan {{ $laporan->firstItem() ?? 0 }}–{{ $laporan->lastItem() ?? 0 }} dari {{ $laporan->total() }} laporan</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('ceo.laporan.export.pdf', request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                        <i data-lucide="file-text" class="h-4 w-4"></i> Export PDF
                    </a>
                    <a href="{{ route('ceo.laporan.export.excel', request()->query()) }}" class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100">
                        <i data-lucide="sheet" class="h-4 w-4"></i> Export Excel
                    </a>
                </div>
            </div>

            {{-- TABEL --}}
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[1000px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="{{ $th }}">Tiket</th>
                            <th class="{{ $th }}">Tanggal</th>
                            <th class="{{ $th }}">Pelapor</th>
                            <th class="{{ $th }}">Mesin / Line</th>
                            <th class="{{ $th }}">Urgensi</th>
                            <th class="{{ $th }}">Status</th>
                            <th class="{{ $th }} text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($laporan as $item)
                            @php
                                $urgensiMap = ['rendah'=>'bg-green-50 text-green-700','sedang'=>'bg-amber-50 text-amber-700','tinggi'=>'bg-orange-50 text-orange-700','kritis'=>'bg-red-50 text-red-700'];
                                $urgensiClass = $urgensiMap[$item->tingkat_urgensi] ?? 'bg-slate-100 text-slate-600';
                                $statusClass = 'bg-slate-100 text-slate-700';
                                if ($item->status_laporan === 'selesai') $statusClass = 'bg-green-50 text-green-700';
                                elseif ($item->status_laporan === 'ditolak_leader') $statusClass = 'bg-red-50 text-red-700';
                                elseif (in_array($item->status_laporan, ['menunggu_verifikasi_leader','menunggu_verifikasi_selesai'])) $statusClass = 'bg-amber-50 text-amber-700';
                            @endphp
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-3 py-3 align-middle">
                                    <span class="font-mono text-xs font-semibold text-slate-900 whitespace-nowrap">{{ $item->nomor_tiket }}</span>
                                </td>
                                <td class="px-3 py-3 align-middle whitespace-nowrap">
                                    <p class="text-xs font-medium text-slate-800">{{ $item->tanggal_lapor?->format('d M Y') ?? '-' }}</p>
                                    <p class="text-[10px] text-slate-400">{{ $item->tanggal_lapor?->format('H:i') ?? '' }}</p>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="flex items-center gap-2">
                                        <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-semibold text-brand-300">
                                            {{ strtoupper(substr($item->user?->nama_user ?? '?', 0, 1)) }}
                                        </div>
                                        <span class="truncate text-slate-700 text-xs">{{ $item->user?->nama_user ?? '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-slate-800">{{ $item->mesin?->nama_mesin ?? '-' }}</p>
                                        <p class="text-[10px] text-slate-400">Produk: {{ $item->produk ?: '-' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $item->line?->nama_line_produksi ?? '-' }} · {{ $item->line?->gedung?->nama_gedung ?? '-' }}</p>
                                    </div>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-semibold whitespace-nowrap {{ $urgensiClass }}">
                                        {{ $item->urgencyLabel() }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 align-middle">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-semibold whitespace-nowrap {{ $statusClass }}">
                                        {{ $item->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right align-middle">
                                    <a href="{{ route('ceo.laporan.show', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                        <span>Detail</span> <i data-lucide="arrow-up-right" class="h-3 w-3"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50"><i data-lucide="inbox" class="h-8 w-8"></i></span>
                                        <p class="text-sm">Belum ada laporan sesuai filter.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($laporan->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">Menampilkan {{ $laporan->firstItem() ?? 0 }} sampai {{ $laporan->lastItem() ?? 0 }} dari {{ $laporan->total() }}</p>
                    <nav aria-label="Navigasi halaman" class="flex flex-wrap items-center gap-2">
                        @if($laporan->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-left" class="h-4 w-4"></i></span>
                        @else
                            <a href="{{ $laporan->appends(request()->query())->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"><i data-lucide="chevron-left" class="h-4 w-4"></i></a>
                        @endif
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $laporan->currentPage() }}" min="1" max="{{ $laporan->lastPage() }}" onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $laporan->lastPage() }}); }" class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield]">
                            <span class="text-xs text-slate-500">dari {{ $laporan->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $laporan->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 transition hover:bg-slate-200 hover:text-slate-900"><i data-lucide="corner-down-left" class="h-3 w-3"></i></button>
                        </div>
                        @if($laporan->hasMorePages())
                            <a href="{{ $laporan->appends(request()->query())->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"><i data-lucide="chevron-right" class="h-4 w-4"></i></a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400"><i data-lucide="chevron-right" class="h-4 w-4"></i></span>
                        @endif
                    </nav>
                </div>
            @endif

        </div>
    </section>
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

        // Filter Dinamis (Gedung -> Line).
        // Dipanggil ulang setelah live search mengganti isi tabel.
        function initDynamicLineFilter() {
            const gedungSelect = document.getElementById('id_gedung');
            const lineSelect = document.getElementById('id_line_produksi');

            if (!gedungSelect || !lineSelect) return;

            const allLineOptions = Array.from(lineSelect.options);

            function filterLines() {
                const selectedGedung = gedungSelect.value;
                const currentLine = lineSelect.value;

                lineSelect.innerHTML = '';

                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.textContent = 'Semua Line';
                lineSelect.appendChild(defaultOption);

                let hasMatch = false;
                allLineOptions.forEach(option => {
                    if (!option.value) return;
                    const lineGedungId = option.getAttribute('data-gedung-id');
                    if (!selectedGedung || lineGedungId === selectedGedung) {
                        const clonedOption = option.cloneNode(true);
                        if (clonedOption.value === currentLine) {
                            clonedOption.selected = true;
                            hasMatch = true;
                        }
                        lineSelect.appendChild(clonedOption);
                    }
                });

                if (selectedGedung && !hasMatch && currentLine !== '') {
                    lineSelect.value = '';
                }
            }

            gedungSelect.addEventListener('change', filterLines);

            if (gedungSelect.value) filterLines();
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (typeof refreshIcons === 'function') refreshIcons();
            initDynamicLineFilter();
        });

        document.addEventListener('live-search:updated', function () {
            initDynamicLineFilter();
        });
    </script>
@endpush