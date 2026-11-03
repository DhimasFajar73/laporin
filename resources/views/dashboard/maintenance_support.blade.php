@extends('layouts.app')
@section('title', 'Dashboard Maintenance Support')
@section('heading', 'Dashboard')
@section('content')
<div class="mb-5 sm:mb-6"><h2 class="text-xl sm:text-2xl font-bold text-slate-900">Selamat datang, {{ auth()->user()->nama_user }}</h2><p class="text-sm text-slate-500 mt-1">Pantau kondisi mesin dan kelola data mesin di line produksi.</p></div>

@if(auth()->user()->hasPermission('dashboard.machine_stats'))
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-5">
        @foreach([['Total Mesin','total_mesin','cpu'],['Kondisi Baik','mesin_baik','check-circle-2'],['Mesin Rusak','mesin_rusak','alert-triangle'],['Maintenance','mesin_maintenance','wrench']] as [$label,$key,$icon])
            <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200 hover:shadow-md transition"><div class="w-10 h-10 rounded-xl bg-slate-100 flex items-center justify-center mb-3"><i data-lucide="{{ $icon }}" class="w-5 h-5 text-slate-700"></i></div><p class="text-xs font-medium text-slate-500 mb-1">{{ $label }}</p><p class="text-2xl sm:text-3xl font-bold text-slate-900">{{ $stats[$key] ?? 0 }}</p></div>
        @endforeach
    </div>
@endif

@if(auth()->user()->hasPermission('dashboard.machines_attention'))
    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3"><div class="flex items-center gap-2"><i data-lucide="alert-triangle" class="w-5 h-5 text-red-600"></i><div><h3 class="font-bold text-slate-900">Mesin Perlu Perhatian</h3><p class="text-xs text-slate-500">Mesin dengan kondisi rusak ringan / berat</p></div></div>
            @if(auth()->user()->hasPermission('mesin.read'))<a href="{{ route('mesin.index') }}" class="hidden sm:inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-slate-900">Lihat Semua <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i></a>@endif
        </div>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50"><tr>
            <th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kode Mesin</th><th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Nama Mesin</th><th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Line</th><th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Gedung</th><th class="text-left py-3 px-3 sm:px-5 text-[10px] font-semibold uppercase tracking-wider text-slate-500">Kondisi</th>
        </tr></thead><tbody>
            @forelse($mesinRusak as $m)
                <tr class="border-b border-slate-100 hover:bg-slate-50/60 transition"><td class="py-3 px-3 sm:px-5 font-mono font-semibold text-slate-900">{{ $m->kode_mesin }}</td><td class="py-3 px-3 sm:px-5 text-slate-700">{{ $m->nama_mesin }}</td><td class="py-3 px-3 sm:px-5 text-slate-700">{{ $m->line?->nama_line_produksi ?? '-' }}</td><td class="py-3 px-3 sm:px-5 text-slate-700">{{ $m->line?->gedung?->nama_gedung ?? '-' }}</td><td class="py-3 px-3 sm:px-5">@if($m->kondisi_mesin === 'rusak_berat')<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-red-50 text-red-700">Rusak Berat</span>@else<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700">Rusak Ringan</span>@endif</td></tr>
            @empty <tr><td colspan="5" class="py-12 text-center text-sm text-slate-400">Semua mesin dalam kondisi baik.</td></tr> @endforelse
        </tbody></table></div>
        @if(auth()->user()->hasPermission('mesin.read'))<div class="sm:hidden px-4 py-3 border-t border-slate-100 text-center"><a href="{{ route('mesin.index') }}" class="text-xs font-semibold text-slate-500">Lihat Semua Mesin</a></div>@endif
    </div>
@endif
@endsection
