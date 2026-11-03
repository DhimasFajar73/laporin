@extends('layouts.app')
@section('title', 'Dashboard Leader Area')
@section('heading', 'Dashboard')
@section('content')
<div class="mb-5 sm:mb-6"><h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama_user }}</h2><p class="text-sm text-slate-500 mt-1">Pantau dan verifikasi laporan kerusakan di area tanggung jawab Anda.</p></div>

@if(auth()->user()->hasPermission('dashboard.report_stats'))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([
            ['Verifikasi Awal', 'menunggu_verifikasi', 'clock'],
            ['Verifikasi Akhir', 'menunggu_verifikasi_akhir', 'check-circle-2'],
            ['Sedang Proses', 'sedang_proses', 'wrench'],
            ['Selesai', 'selesai', 'check-check'],
        ] as [$label, $key, $icon])
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition">
                <div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center mb-3"><i data-lucide="{{ $icon }}" class="w-5 h-5 text-slate-700"></i></div>
                <p class="text-xs font-medium text-slate-500 mb-1">{{ $label }}</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats[$key] ?? 0 }}</p>
            </div>
        @endforeach
    </div>
@endif

@if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))
    <div class="mb-4 sm:mb-5"><a href="{{ route('leader.laporan.index') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800"><i data-lucide="shield-check" class="w-4 h-4"></i><span>Halaman Verifikasi</span></a></div>
@endif

<div class="mb-4 sm:mb-5"><a href="{{ route('profile.password') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-200 text-sm font-semibold text-slate-700 hover:bg-slate-50"><i data-lucide="key-round" class="w-4 h-4"></i>Ganti Password</a></div>

@if(auth()->user()->hasPermission('dashboard.recent_reports'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-4 sm:px-5 py-4 border-b border-slate-100"><div class="flex items-center gap-2"><i data-lucide="list" class="w-4 h-4"></i><h3 class="font-bold text-slate-900">Laporan di Area Anda</h3></div>
            @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))<a href="{{ route('leader.laporan.index') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900">Lihat Semua <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>@endif
        </div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Tiket</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Pelapor</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Mesin</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line</th>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Status</th>
            @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))<th class="text-right py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Aksi</th>@endif
        </tr></thead><tbody>
            @forelse($recent as $item)
                <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition">
                    <td class="py-3 px-3 sm:px-5"><div class="font-semibold text-slate-900 font-mono text-xs whitespace-nowrap">{{ $item->nomor_tiket }}</div><div class="text-[10px] text-slate-400 mt-0.5 whitespace-nowrap">{{ $item->tanggal_lapor?->format('d M Y H:i') }}</div></td>
                    <td class="py-3 px-3 sm:px-5 text-xs text-slate-700 whitespace-nowrap">{{ $item->user?->nama_user ?? '-' }}</td>
                    <td class="py-3 px-3 sm:px-5 text-xs text-slate-700 whitespace-nowrap">{{ $item->mesin?->nama_mesin ?? '-' }}</td>
                    <td class="py-3 px-3 sm:px-5 text-xs text-slate-700 whitespace-nowrap">{{ $item->line?->nama_line_produksi ?? '-' }}</td>
                    <td class="py-3 px-3 sm:px-5"><span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold whitespace-nowrap bg-slate-100 text-slate-700">{{ $item->statusLabel() }}</span></td>
                    @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))<td class="py-3 px-3 sm:px-5 text-right"><a href="{{ route('leader.laporan.show', $item) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800">Detail</a></td>@endif
                </tr>
            @empty <tr><td colspan="{{ auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']) ? 6 : 5 }}" class="py-12 text-center text-sm text-slate-400">Belum ada laporan di area Anda.</td></tr> @endforelse
        </tbody></table></div>
        @if(auth()->user()->hasAnyPermission(['laporan.verify','laporan.final_verify']))<div class="sm:hidden px-4 py-3 border-t border-slate-100 text-center"><a href="{{ route('leader.laporan.index') }}" class="text-xs font-semibold text-slate-500">Lihat Semua Laporan</a></div>@endif
    </div>
@endif
@endsection
