@extends('layouts.app')

@section('title', 'Semua Notifikasi')
@section('heading', 'Notifikasi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')
@php
    $card = 'rounded-3xl border border-slate-200/70 bg-white shadow-sm';
@endphp

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============ HERO ============ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="glass-chip inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 py-1.5 pl-3 pr-4 text-xs font-medium text-slate-600">
                    <i data-lucide="bell" class="h-3.5 w-3.5"></i>
                    {{ $unreadCount }} notifikasi belum dibaca
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Kotak Masuk
                </h2>
                <p data-reveal class="mt-3 max-w-2xl text-sm text-slate-500 sm:text-base">
                    Daftar riwayat pemberitahuan laporan dan sistem LaporIN.
                </p>
            </div>

            @if($unreadCount > 0)
                <form action="{{ route('notifications.mark-all-read') }}" method="POST" data-reveal>
                    @csrf
                    <button type="submit" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="check-check" class="h-4 w-4"></i>
                        <span>Tandai Semua Dibaca</span>
                    </button>
                </form>
            @endif
        </div>
    </section>

    {{-- ============ DAFTAR NOTIFIKASI ============ --}}
    <section data-reveal class="{{ $card }}">
        
        <div class="divide-y divide-slate-100">
            @forelse($notifications as $notification)
                @php
                    $isUnread = is_null($notification->read_at);
                    $status = $notification->data['status'] ?? null;
                    $nomorTiket = $notification->data['nomor_tiket'] ?? null;
                    $pesan = $notification->data['pesan'] ?? 'Tidak ada pesan.';
                    $mintaReset = !empty($notification->data['reset_user_id']);
                    $bisaDibuka = $mintaReset || !empty($notification->data['laporan_id']);
                @endphp

                <div class="flex flex-col gap-4 p-4 transition hover:bg-slate-50/60 sm:flex-row sm:items-start sm:p-5 lg:px-6 {{ $isUnread ? 'bg-blue-50/30' : '' }}">
                    
                    {{-- Ikon Notifikasi --}}
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $isUnread ? 'bg-blue-100 text-blue-600 ring-1 ring-blue-200' : 'bg-slate-100 text-slate-500 ring-1 ring-slate-200' }}">
                        <i data-lucide="{{ $isUnread ? 'bell-ring' : 'bell' }}" class="h-5 w-5"></i>
                    </div>
                    
                    {{-- Konten Notifikasi --}}
                    <div class="min-w-0 flex-1">
                        <div class="mb-1 flex flex-wrap items-center gap-2">
                            {{-- Nomor Tiket sebagai Judul --}}
                            @if($nomorTiket)
                                <p class="text-sm font-bold text-slate-900">
                                    Laporan #{{ $nomorTiket }}
                                </p>
                            @else
                                <p class="text-sm font-bold text-slate-900">
                                    {{ $mintaReset ? 'Permintaan Reset Password' : 'Notifikasi Sistem' }}
                                </p>
                            @endif

                            {{-- Badge Status --}}
                            @if($status)
                                <span class="inline-flex items-center rounded-full bg-slate-200/70 px-2.5 py-0.5 text-[10px] font-semibold text-slate-700">
                                    {{ ucwords(str_replace('_', ' ', $status)) }}
                                </span>
                            @endif
                        </div>

                        {{-- Pesan --}}
                        <p class="text-sm leading-relaxed text-slate-600">
                            {{ $pesan }}
                        </p>
                        
                        {{-- Waktu --}}
                        <p class="mt-2 flex items-center gap-1.5 text-xs text-slate-400">
                            <i data-lucide="clock" class="h-3 w-3"></i>
                            {{ $notification->created_at->diffForHumans() }}
                        </p>
                    </div>

                    {{-- Tombol Aksi --}}
                    @if($bisaDibuka)
                        <div class="mt-2 shrink-0 sm:mt-0 sm:self-center">
                            <a href="{{ route('notifications.read', $notification->id) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                <span>Lihat Detail</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="py-20 text-center">
                    <div class="mx-auto flex max-w-xs flex-col items-center">
                        <span class="mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-slate-50 ring-1 ring-slate-100">
                            <i data-lucide="bell-off" class="h-8 w-8 text-slate-400"></i>
                        </span>
                        <p class="text-sm font-semibold text-slate-800">Belum ada notifikasi</p>
                        <p class="mt-1 text-xs text-slate-500">Kamu akan menerima pemberitahuan jika ada pembaruan terkait laporan atau aktivitas sistem.</p>
                    </div>
                </div>
            @endforelse
        </div>

        {{-- Pagination --}}
        @if($notifications->hasPages())
            <div class="border-t border-slate-100 px-4 py-4 sm:px-6">
                {{ $notifications->links() }}
            </div>
        @endif
    </section>

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush