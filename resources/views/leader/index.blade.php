@extends('layouts.app')

@section('title', 'Verifikasi Leader')
@section('heading', 'Verifikasi Leader')

@section('content')

{{-- ============================================ --}}
{{-- PAGE HEADER --}}
{{-- ============================================ --}}

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">

    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Verifikasi Leader</h2>
        <p class="text-sm text-slate-500 mt-1">
            Validasi laporan dan hasil perbaikan. Klik <strong>Detail</strong> untuk melihat dan memverifikasi laporan.
        </p>
    </div>

    <a
        href="{{ route('leader.laporan.history') }}"
        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl shrink-0
               border border-slate-200 bg-white text-sm font-semibold text-slate-700
               hover:bg-slate-50 transition"
    >
        <i data-lucide="history" class="w-4 h-4"></i>
        <span>Riwayat Verifikasi</span>
    </a>

</div>


{{-- ============================================ --}}
{{-- CARD: TABEL --}}
{{-- ============================================ --}}

<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- TABLE --}}
    <div class="overflow-x-auto">

        <table class="w-full text-sm min-w-[800px]">

            <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Tiket
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Pelapor
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Mesin
                    </th>

                    <th class="text-left py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Status
                    </th>

                    <th class="text-right py-3.5 px-4 sm:px-6 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">
                        Aksi
                    </th>
                </tr>
            </thead>

            <tbody class="divide-y divide-slate-100">

                @forelse($laporan as $item)

                    <tr class="hover:bg-slate-50/60 transition">

                        {{-- TIKET --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="font-mono font-semibold text-slate-900 text-sm whitespace-nowrap">
                                {{ $item->nomor_tiket }}
                            </div>
                            <div class="text-xs text-slate-400 mt-1 whitespace-nowrap">
                                {{ $item->tanggal_lapor?->format('d M Y · H:i') }}
                            </div>
                        </td>

                        {{-- PELAPOR --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="text-sm text-slate-700 whitespace-nowrap">
                                {{ $item->user?->nama_user ?? '-' }}
                            </div>
                        </td>

                        {{-- MESIN --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            <div class="text-sm text-slate-700 whitespace-nowrap">
                                {{ $item->mesin?->nama_mesin ?? '-' }}
                            </div>
                        </td>

                        {{-- STATUS --}}
                        <td class="py-4 px-4 sm:px-6 align-middle">
                            @php
                                $statusClass = match($item->status_laporan) {
                                    'menunggu_verifikasi_leader',
                                    'menunggu_verifikasi_selesai'
                                        => 'bg-amber-50 text-amber-700',
                                    'ditolak_leader',
                                    'perbaikan_ulang'
                                        => 'bg-red-50 text-red-700',
                                    'selesai'
                                        => 'bg-emerald-50 text-emerald-700',
                                    'disetujui_leader',
                                    'diambil_teknisi'
                                        => 'bg-blue-50 text-blue-700',
                                    default
                                        => 'bg-slate-100 text-slate-700',
                                };
                            @endphp

                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap {{ $statusClass }}">
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        {{-- AKSI: CUMA DETAIL --}}
                        <td class="py-4 px-4 sm:px-6 align-middle text-right">
                            <a
                                href="{{ route('leader.laporan.show', $item) }}"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold
                                       bg-slate-900 text-white hover:bg-slate-800 transition whitespace-nowrap"
                            >
                                <span>Detail</span>
                                <i data-lucide="arrow-right" class="w-3 h-3"></i>
                            </a>
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="py-20 text-center">
                            <div class="flex flex-col items-center gap-3">
                                <div class="w-16 h-16 rounded-full bg-slate-100 flex items-center justify-center">
                                    <i data-lucide="inbox" class="w-8 h-8 text-slate-400"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-semibold text-slate-700">
                                        Tidak ada laporan
                                    </p>
                                    <p class="text-xs text-slate-400 mt-1">
                                        Belum ada laporan yang perlu diverifikasi.
                                    </p>
                                </div>
                            </div>
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- PAGINATION --}}
    @if($laporan->hasPages())
        <div class="border-t border-slate-100 bg-slate-50/40 px-4 py-4 sm:px-6">
            {{ $laporan->links() }}
        </div>
    @endif

</div>

@endsection