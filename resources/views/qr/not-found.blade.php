@extends('layouts.qr')

@section('title', 'QR Code Tidak Ditemukan')
@section('heading', 'QR Code Tidak Ditemukan')

@section('content')

<div class="max-w-xl mx-auto">
    <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50 px-6 py-10 text-center">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-3xl border border-rose-100 bg-rose-50">
                <i data-lucide="qr-code" class="h-8 w-8 text-rose-500"></i>
            </div>

            <h1 class="mt-4 text-xl font-extrabold text-slate-900 sm:text-2xl">
                QR Code Tidak Ditemukan
            </h1>

            <p class="mx-auto mt-2 max-w-md text-sm text-slate-500">
                Token QR tidak valid, sudah tidak berlaku, atau mesin terkait
                sudah diarsipkan. Pastikan Anda memindai QR Code resmi LaporIN
                yang masih berlaku.
            </p>
        </div>

        <div class="space-y-3 p-5 sm:p-6">
            @auth
                <a href="{{ route('qr.scan') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                    <i data-lucide="scan-line" class="h-4 w-4"></i>
                    <span>Scan QR Lagi</span>
                </a>

                <a href="{{ route('dashboard') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="layout-dashboard" class="h-4 w-4"></i>
                    <span>Kembali ke Dashboard</span>
                </a>
            @else
                <a href="{{ route('login') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800">
                    <i data-lucide="log-in" class="h-4 w-4"></i>
                    <span>Login ke LaporIN</span>
                </a>

                <a href="{{ route('landing') }}"
                   class="flex w-full items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            @endauth

            <div class="rounded-2xl border border-blue-100 bg-blue-50 p-4">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="mt-0.5 h-4 w-4 shrink-0 text-blue-600"></i>
                    <p class="text-xs leading-relaxed text-blue-800">
                        QR Code hanya berfungsi sebagai identitas mesin. Untuk
                        melaporkan kerusakan atau mengelola data mesin, Anda
                        tetap harus login dan memiliki hak akses yang sesuai.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <p class="mt-6 text-center text-xs text-slate-400">
        Powered by LaporIN — Sistem Monitoring dan Pelaporan Kerusakan Infrastruktur Industri
    </p>
</div>

@endsection
