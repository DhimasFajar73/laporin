@extends('layouts.app')

@section('title', 'Laporan & Analitik')
@section('heading', 'Laporan & Analitik')

@section('content')

<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Laporan &amp; Analitik</h2>
    <p class="text-sm text-slate-500 mt-1">
        Analisis seluruh laporan kerusakan mesin di pabrik.
    </p>
</div>

{{-- ============================================ --}}
{{-- STAT CARDS                                    --}}
{{-- ============================================ --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0">
                <i data-lucide="file-text" class="w-4 h-4 sm:w-5 sm:h-5 text-blue-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Total Laporan</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['total'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-purple-100 flex items-center justify-center shrink-0">
                <i data-lucide="activity" class="w-4 h-4 sm:w-5 sm:h-5 text-purple-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Sedang Proses</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['proses'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-100 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-4 h-4 sm:w-5 sm:h-5 text-emerald-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Selesai</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['selesai'] }}</p>
    </div>

    <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
        <div class="flex items-start justify-between mb-3">
            <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-red-100 flex items-center justify-center shrink-0">
                <i data-lucide="x-circle" class="w-4 h-4 sm:w-5 sm:h-5 text-red-600"></i>
            </div>
        </div>
        <p class="text-[11px] sm:text-xs font-medium text-slate-500 mb-1">Ditolak</p>
        <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats['ditolak'] }}</p>
    </div>

</div>

{{-- ============================================ --}}
{{-- FILTER CARD                                   --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden mb-4 sm:mb-5">

    <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center gap-2">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
            <i data-lucide="filter" class="w-4 h-4 text-brand-300"></i>
        </div>
        <div>
            <h3 class="font-bold text-slate-900">Filter</h3>
            <p class="text-xs text-slate-500">Saring data laporan sesuai kebutuhan</p>
        </div>
    </div>

    <form method="GET" action="{{ route('ceo.laporan.index') }}" class="p-4 sm:p-5">

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 mb-4">

            {{-- PERIODE --}}
            <div>
                <label for="periode" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Periode
                </label>
                <div class="relative">
                    <i data-lucide="calendar" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="periode" id="periode"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="hari"   {{ $periode === 'hari'   ? 'selected' : '' }}>Hari Ini</option>
                        <option value="minggu" {{ $periode === 'minggu' ? 'selected' : '' }}>Minggu Ini</option>
                        <option value="bulan"  {{ $periode === 'bulan'  ? 'selected' : '' }}>Bulan Ini</option>
                        <option value="tahun"  {{ $periode === 'tahun'  ? 'selected' : '' }}>Tahun Ini</option>
                        <option value="all"    {{ $periode === 'all'    ? 'selected' : '' }}>Semua</option>
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- GEDUNG --}}
            <div>
                <label for="id_gedung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Gedung
                </label>
                <div class="relative">
                    <i data-lucide="building-2" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="id_gedung" id="id_gedung"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Gedung</option>
                        @foreach($gedungs as $g)
                            <option value="{{ $g->id_gedung }}" {{ (string) $idGedung === (string) $g->id_gedung ? 'selected' : '' }}>
                                {{ $g->nama_gedung }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- LINE --}}
            <div>
                <label for="id_line_produksi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Line Produksi
                </label>
                <div class="relative">
                    <i data-lucide="git-branch" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="id_line_produksi" id="id_line_produksi"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Line</option>
                        @foreach($lines as $l)
                            <option value="{{ $l->id_line_produksi }}" 
                                    data-gedung-id="{{ $l->id_gedung }}"
                                    {{ (string) $idLine === (string) $l->id_line_produksi ? 'selected' : '' }}>
                                {{ $l->nama_line_produksi }} — {{ $l->gedung?->nama_gedung }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- STATUS --}}
            <div>
                <label for="status" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Status
                </label>
                <div class="relative">
                    <i data-lucide="activity" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="status" id="status"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Status</option>
                        @foreach(config('laporin.report_statuses', []) as $key => $label)
                            <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- URGENSI --}}
            <div>
                <label for="urgensi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Tingkat Urgensi
                </label>
                <div class="relative">
                    <i data-lucide="alert-circle" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                    <select name="urgensi" id="urgensi"
                            class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                   focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                        <option value="">Semua Urgensi</option>
                        @foreach(config('laporin.urgencies', []) as $key => $label)
                            <option value="{{ $key }}" {{ $urgensi === $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                </div>
            </div>

            {{-- SEARCH --}}
            <div>
                <label for="search" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                    Cari
                </label>
                <div class="relative">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                    <input type="text" name="search" id="search"
                           value="{{ $search }}"
                           placeholder="Cari tiket / deskripsi..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                  focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                </div>
            </div>

        </div>

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-end gap-2">
            <a href="{{ route('ceo.laporan.index') }}"
               class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl
                      border border-slate-200 bg-white text-sm font-semibold text-slate-600
                      hover:bg-slate-100 transition">
                <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                <span>Reset</span>
            </a>

            <button type="submit"
                    class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                           bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                <i data-lucide="search" class="w-4 h-4"></i>
                <span>Terapkan Filter</span>
            </button>
        </div>

    </form>

</div>

{{-- ============================================ --}}
{{-- TABLE LAPORAN                                --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h3 class="font-bold text-slate-900">Daftar Laporan</h3>
            <p class="text-xs text-slate-500">
                Menampilkan {{ $laporan->firstItem() ?? 0 }}–{{ $laporan->lastItem() ?? 0 }}
                dari {{ $laporan->total() }} laporan
            </p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('ceo.laporan.export.pdf', request()->query()) }}"
            class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl
                    border border-red-200 bg-red-50 text-red-700 text-xs font-semibold
                    hover:bg-red-100 transition">
                <i data-lucide="file-text" class="w-4 h-4"></i>
                <span>Export PDF</span>
            </a>

            <a href="{{ route('ceo.laporan.export.excel', request()->query()) }}"
            class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-xl
                    border border-emerald-200 bg-emerald-50 text-emerald-700 text-xs font-semibold
                    hover:bg-emerald-100 transition">
                <i data-lucide="sheet" class="w-4 h-4"></i>
                <span>Export Excel</span>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tiket</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Pelapor</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mesin</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urgensi</th>
                    <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                    <th class="text-right py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($laporan as $item)
                    <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="font-mono font-semibold text-slate-900 whitespace-nowrap">
                                {{ $item->nomor_tiket }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top text-slate-600 text-xs whitespace-nowrap">
                            {{ $item->tanggal_lapor?->format('d M Y') ?? '-' }}
                            <div class="text-slate-400 text-[10px]">
                                {{ $item->tanggal_lapor?->format('H:i') ?? '' }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="flex items-center gap-2">
                                <div class="w-7 h-7 rounded-lg bg-slate-900 flex items-center justify-center text-brand-300 font-semibold text-xs shrink-0">
                                    {{ strtoupper(substr($item->user?->nama_user ?? '?', 0, 1)) }}
                                </div>
                                <span class="text-slate-700 whitespace-nowrap">
                                    {{ $item->user?->nama_user ?? '-' }}
                                </span>
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="text-slate-700 whitespace-nowrap">
                                {{ $item->mesin?->nama_mesin ?? '-' }}
                            </div>
                            <div class="text-[10px] text-slate-400 font-mono">
                                {{ $item->mesin?->kode_mesin ?? '-' }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            <div class="text-slate-700 whitespace-nowrap">
                                {{ $item->line?->nama_line_produksi ?? '-' }}
                            </div>
                            <div class="text-[10px] text-slate-400">
                                {{ $item->line?->gedung?->nama_gedung ?? '-' }}
                            </div>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            @php
                                $urgensiMap = [
                                    'rendah' => 'bg-green-50 text-green-700',
                                    'sedang' => 'bg-amber-50 text-amber-700',
                                    'tinggi' => 'bg-orange-50 text-orange-700',
                                    'kritis' => 'bg-red-50 text-red-700',
                                ];
                                $urgensiClass = $urgensiMap[$item->tingkat_urgensi] ?? 'bg-slate-100 text-slate-600';
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap {{ $urgensiClass }}">
                                {{ $item->urgencyLabel() }}
                            </span>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top">
                            @php
                                $statusClass = 'bg-slate-100 text-slate-700';
                                switch ($item->status_laporan) {
                                    case 'selesai':
                                        $statusClass = 'bg-green-50 text-green-700';
                                        break;
                                    case 'ditolak_leader':
                                        $statusClass = 'bg-red-50 text-red-700';
                                        break;
                                    case 'menunggu_verifikasi_leader':
                                    case 'menunggu_verifikasi_selesai':
                                        $statusClass = 'bg-amber-50 text-amber-700';
                                        break;
                                }
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap {{ $statusClass }}">
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        <td class="py-3 px-3 sm:px-5 align-top text-right">
                            <a href="{{ route('ceo.laporan.show', $item) }}"
                               class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold
                                      bg-slate-900 text-white hover:bg-slate-800 transition whitespace-nowrap">
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </td>

                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-12 text-center">
                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                <i data-lucide="inbox" class="w-12 h-12"></i>
                                <p class="text-sm">Belum ada laporan sesuai filter.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($laporan->hasPages())
        <div class="px-4 sm:px-5 py-4 border-t border-slate-100">
            {{ $laporan->links() }}
        </div>
    @endif

</div>

{{-- Script Filter Dinamis (Gedung -> Line) --}}
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const gedungSelect = document.getElementById('id_gedung');
        const lineSelect = document.getElementById('id_line_produksi');

        if (gedungSelect && lineSelect) {
            const allLineOptions = Array.from(lineSelect.options);

            function filterLines() {
                const selectedGedung = gedungSelect.value;
                const currentLine = lineSelect.value;

                lineSelect.innerHTML = '';
                
                // Tambahkan opsi default
                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.textContent = 'Semua Line';
                lineSelect.appendChild(defaultOption);

                let hasMatch = false;

                allLineOptions.forEach(option => {
                    if (!option.value) return; // Skip default option dari awal

                    const lineGedungId = option.getAttribute('data-gedung-id');

                    // Jika tidak ada gedung yang dipilih, atau gedung line sama dengan gedung terpilih
                    if (!selectedGedung || lineGedungId === selectedGedung) {
                        const clonedOption = option.cloneNode(true);
                        if (clonedOption.value === currentLine) {
                            clonedOption.selected = true;
                            hasMatch = true;
                        }
                        lineSelect.appendChild(clonedOption);
                    }
                });

                // Jika line yang tadinya dipilih tidak ada di gedung baru, reset
                if (selectedGedung && !hasMatch && currentLine !== '') {
                    lineSelect.value = '';
                }
            }

            gedungSelect.addEventListener('change', filterLines);
            
            // Jalankan saat pertama kali load (jika ada filter gedung yang aktif)
            if (gedungSelect.value) {
                filterLines();
            }
        }
    });
</script>

@endsection