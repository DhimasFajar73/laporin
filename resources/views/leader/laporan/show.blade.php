@if (
    auth()->user()->hasPermission('laporan.verify')
    && in_array($laporan->status_laporan, [
        'diambil_teknisi',
        'dalam_pengecekan',
        'menunggu_sparepart',
        'sedang_diperbaiki',
        'perbaikan_ulang',
    ])
    && $laporan->id_teknisi_aktif
)
    <a
        href="{{ route('leader.laporan.handover.form', $laporan->id_laporan_kerusakan) }}"
        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700"
    >
        <i data-lucide="repeat-2" class="h-4 w-4"></i>
        Alihkan Teknisi
    </a>
@endif