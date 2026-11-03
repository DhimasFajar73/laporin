@extends('layouts.app')

@section('title', 'Dashboard Operator')
@section('heading', 'Dashboard')

@section('content')
<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama_user }}</h2>
    <p class="text-sm text-slate-500 mt-1">Pantau laporan kerusakan mesin yang Anda buat.</p>
</div>

@if(auth()->user()->hasPermission('dashboard.report_stats'))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([
            ['Total Laporan', 'total_laporan', 'file-text', 'blue'],
            ['Menunggu', 'menunggu', 'clock', 'amber'],
            ['Dalam Proses', 'proses', 'wrench', 'purple'],
            ['Selesai', 'selesai', 'check-circle-2', 'green'],
        ] as [$label, $key, $icon, $color])
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center mb-3 bg-slate-100"><i data-lucide="{{ $icon }}" class="w-5 h-5 text-slate-700"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">{{ $label }}</p>
                <p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats[$key] ?? 0 }}</p>
            </div>
        @endforeach
    </div>
@endif

<div class="mb-4 sm:mb-5">
        <h3 class="text-sm font-semibold text-slate-700 mb-3 flex items-center gap-2"><i data-lucide="zap" class="w-4 h-4 text-slate-500"></i>Aksi Cepat</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            @if(auth()->user()->hasPermission('laporan.create'))
                <a href="{{ route('laporan.create') }}" class="group flex items-center gap-3 p-4 rounded-2xl bg-slate-900 text-white hover:bg-slate-800 transition"><div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center shrink-0"><i data-lucide="plus-circle" class="w-5 h-5 text-white"></i></div><div class="flex-1 min-w-0"><p class="text-sm font-semibold">Buat Laporan Baru</p><p class="text-xs text-slate-300 mt-0.5">Laporkan kerusakan mesin</p></div><i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            @endif
            @if(auth()->user()->hasPermission('laporan.history'))
                <a href="{{ route('laporan.index') }}" class="group flex items-center gap-3 p-4 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 transition"><div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center shrink-0"><i data-lucide="history" class="w-5 h-5 text-blue-600"></i></div><div class="flex-1 min-w-0"><p class="text-sm font-semibold text-slate-900">Riwayat Laporan</p><p class="text-xs text-slate-500 mt-0.5">Lihat semua laporan Anda</p></div><i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            @endif
            <a href="{{ route('profile.password') }}" class="group flex items-center gap-3 p-4 rounded-2xl bg-white border border-slate-200 hover:bg-slate-50 transition"><div class="w-10 h-10 rounded-xl bg-purple-100 flex items-center justify-center shrink-0"><i data-lucide="key-round" class="w-5 h-5 text-purple-600"></i></div><div class="flex-1 min-w-0"><p class="text-sm font-semibold text-slate-900">Ganti Password</p><p class="text-xs text-slate-500 mt-0.5">Perbarui keamanan akun</p></div><i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        </div>
</div>

@if(auth()->user()->hasPermission('dashboard.recent_reports'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-4 border-b border-slate-100"><div class="flex items-center gap-2"><i data-lucide="list" class="w-4 h-4"></i><h3 class="font-bold text-slate-900">Laporan Terbaru Anda</h3></div>
            @if(auth()->user()->hasPermission('laporan.history'))<a href="{{ route('laporan.index') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900"><span>Lihat Semua</span><i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>@endif
        </div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tiket</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Mesin</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Urgensi</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
            @if(auth()->user()->hasPermission('laporan.history'))<th class="text-right py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>@endif
        </tr></thead><tbody>
            @forelse($recent as $item)
                <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">
                    <td class="py-3 px-3 sm:px-5"><div class="font-semibold text-slate-900 font-mono text-xs whitespace-nowrap">{{ $item->nomor_tiket }}</div><div class="text-[10px] text-slate-400 mt-0.5 whitespace-nowrap">{{ $item->tanggal_lapor?->format('d M Y H:i') }}</div></td>
                    <td class="py-3 px-3 sm:px-5 text-xs text-slate-700 whitespace-nowrap">{{ $item->mesin?->nama_mesin ?? '-' }}</td>
                    <td class="py-3 px-3 sm:px-5 text-xs text-slate-700 whitespace-nowrap">{{ $item->line?->nama_line_produksi ?? '-' }}</td>
                    <td class="py-3 px-3 sm:px-5"><span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700">{{ $item->urgencyLabel() }}</span></td>
                    <td class="py-3 px-3 sm:px-5"><span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700">{{ $item->statusLabel() }}</span></td>
                    @if(auth()->user()->hasPermission('laporan.history'))<td class="py-3 px-3 sm:px-5 text-right"><a href="{{ route('laporan.show', $item) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800">Detail</a></td>@endif
                </tr>
            @empty <tr><td colspan="{{ auth()->user()->hasPermission('laporan.history') ? 6 : 5 }}" class="py-12 text-center text-sm text-slate-400">Belum ada laporan.</td></tr> @endforelse
        </tbody></table></div>
        @if(auth()->user()->hasPermission('laporan.history'))<div class="sm:hidden px-4 py-3 border-t border-slate-100 text-center"><a href="{{ route('laporan.index') }}" class="text-xs font-semibold text-slate-500">Lihat Semua Laporan</a></div>@endif
    </div>
@endif
@endsection
