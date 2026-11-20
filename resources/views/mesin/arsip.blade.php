@extends('layouts.app')

@section('title', 'Arsip Mesin')
@section('heading', 'Arsip Mesin')

@section('content')

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5 sm:mb-6">
    <div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Arsip Mesin</h2>
        <p class="text-sm text-slate-500 mt-1">Daftar mesin yang sudah dinonaktifkan (diarsipkan).</p>
    </div>

    <a href="{{ route('mesin.index') }}" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition shrink-0">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Kembali ke Data Mesin</span>
    </a>
</div>

<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Kode</th>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama</th>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Line</th>
                    <th class="text-left py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal Diarsipkan</th>
                    <th class="text-right py-3 px-4 text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($mesin as $m)
                    <tr class="border-t border-slate-100 hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 align-middle">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-mono font-semibold whitespace-nowrap">
                                <i data-lucide="hash" class="w-3 h-3 text-slate-400"></i>
                                {{ $m->kode_mesin }}
                            </span>
                        </td>
                        <td class="py-3 px-4 align-middle font-semibold text-slate-900 whitespace-nowrap">
                            {{ $m->nama_mesin }}
                        </td>
                        <td class="py-3 px-4 align-middle text-slate-700 whitespace-nowrap">
                            {{ $m->line?->kode_line ?? '-' }}
                        </td>
                        <td class="py-3 px-4 align-middle text-red-600 whitespace-nowrap">
                            <i data-lucide="calendar-x" class="w-3.5 h-3.5 inline-block mr-1"></i>
                            {{ $m->deleted_at->format('d M Y H:i') }}
                        </td>
                        <td class="py-3 px-4 align-middle text-right">
                            <form method="POST" action="{{ route('mesin.restore', $m->id_mesin) }}" onsubmit="return confirm('Kembalikan mesin ini ke daftar aktif?');" class="inline">
                                @csrf
                                @method('PUT')
                                <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 transition">
                                    <i data-lucide="rotate-ccw" class="w-3 h-3"></i>
                                    <span>Kembalikan</span>
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-12 text-center text-slate-400">
                            <div class="flex flex-col items-center gap-2">
                                <i data-lucide="archive" class="w-10 h-10"></i>
                                <p class="text-sm">Tidak ada mesin di arsip.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    
    @if($mesin->hasPages())
        <div class="px-4 py-4 border-t border-slate-100">
            {{ $mesin->links() }}
        </div>
    @endif
</div>

@endsection