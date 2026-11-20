@extends('layouts.app')

@section('title', 'Semua Notifikasi')
@section('heading', 'Notifikasi')

@section('content')
<div class="mb-5 sm:mb-6">
    <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Semua Notifikasi</h2>
    <p class="text-sm text-slate-500 mt-1">Daftar riwayat pemberitahuan laporan dan sistem.</p>
</div>

<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
    <div class="px-4 sm:px-5 py-4 border-b border-slate-100 flex items-center justify-between">
        <h3 class="font-bold text-slate-900">Kotak Masuk</h3>
        @if(auth()->user()->unreadNotifications->count() > 0)
            <form action="{{ route('notifications.mark-all-read') }}" method="POST">
                @csrf
                <button type="submit" class="text-xs font-semibold text-blue-600 hover:text-blue-800 transition">
                    Tandai Semua Dibaca
                </button>
            </form>
        @endif
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($notifications as $notification)
            <div class="p-4 sm:p-5 flex gap-4 hover:bg-slate-50 transition {{ is_null($notification->read_at) ? 'bg-blue-50/30' : '' }}">
                
                {{-- Ikon Notifikasi --}}
                <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ is_null($notification->read_at) ? 'bg-blue-100 text-blue-600' : 'bg-slate-100 text-slate-500' }}">
                    <i data-lucide="bell" class="w-5 h-5"></i>
                </div>
                
                {{-- Konten Notifikasi --}}
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 mb-1">
                        {{-- Menampilkan Nomor Tiket sebagai Judul --}}
                        <p class="text-sm font-bold text-slate-900">
                            Laporan #{{ $notification->data['nomor_tiket'] ?? '-' }}
                        </p>
                        {{-- Badge Status --}}
                        @if(isset($notification->data['status']))
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ ucwords(str_replace('_', ' ', $notification->data['status'])) }}
                            </span>
                        @endif
                    </div>

                    {{-- Menampilkan Pesan --}}
                    <p class="text-sm text-slate-600">
                        {{ $notification->data['pesan'] ?? 'Tidak ada pesan.' }}
                    </p>
                    
                    <p class="text-xs text-slate-400 mt-2">
                        {{ $notification->created_at->diffForHumans() }}
                    </p>
                </div>

                {{-- Tombol Aksi --}}
                @if(isset($notification->data['url']))
                    <div class="shrink-0 flex items-center">
                        <a href="{{ $notification->data['url'] }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-900 text-white hover:bg-slate-800 transition">
                            Lihat
                        </a>
                    </div>
                @endif
            </div>
        @empty
            <div class="py-16 text-center">
                <div class="flex flex-col items-center gap-3 text-slate-400">
                    <div class="w-16 h-16 rounded-full bg-slate-50 flex items-center justify-center">
                        <i data-lucide="bell-off" class="w-8 h-8"></i>
                    </div>
                    <p class="text-sm">Belum ada notifikasi untuk saat ini.</p>
                </div>
            </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($notifications->hasPages())
        <div class="px-4 sm:px-5 py-4 border-t border-slate-100">
            {{ $notifications->links() }}
        </div>
    @endif
</div>
@endsection