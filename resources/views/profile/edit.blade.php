@extends('layouts.app')

@section('content')

<div class="space-y-6">

    {{-- ============================================ --}}
    {{-- HEADER --}}
    {{-- ============================================ --}}

    <div>
        <h1 class="text-2xl font-bold text-slate-900">Profil Saya</h1>
        <p class="text-sm text-slate-500 mt-1">
            Kelola foto profil, data pribadi, penempatan, dan keamanan akun Anda.
        </p>
    </div>

    {{-- Notifikasi sukses ditangani oleh layouts.app agar tidak tampil dua kali. --}}

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ============================================ --}}
        {{-- KOLOM KIRI: FOTO PROFIL --}}
        {{-- ============================================ --}}

        <div class="lg:col-span-1 space-y-6">

            {{-- FOTO PROFIL --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6 text-center">

                <h2 class="font-semibold text-slate-900 mb-4">Foto Profil</h2>

                <div class="flex justify-center mb-4">
                    <x-avatar :user="$user" size="xl" />
                </div>

                <form action="{{ route('profile.foto.update') }}"
                      method="POST"
                      enctype="multipart/form-data"
                      class="space-y-3">

                    @csrf

                    <input type="file" name="foto_profil" accept="image/*" required
                           class="block w-full text-xs text-slate-600
                                  file:mr-2 file:py-2 file:px-3 file:rounded-lg file:border-0
                                  file:text-xs file:font-medium
                                  file:bg-slate-900 file:text-white
                                  hover:file:bg-slate-800 cursor-pointer">

                    @error('foto_profil')
                        <p class="text-red-500 text-xs">{{ $message }}</p>
                    @enderror

                    <button type="submit"
                            class="w-full inline-flex items-center justify-center gap-2
                                   bg-slate-900 text-white px-4 py-2.5 rounded-xl
                                   text-sm font-medium hover:bg-slate-800 transition">
                        <i data-lucide="upload" class="w-4 h-4"></i>
                        Upload Foto
                    </button>

                </form>

                @if($user->foto_profil)
                    <form action="{{ route('profile.foto.delete') }}" method="POST" class="mt-2">
                        @csrf
                        @method('DELETE')

                        <button onclick="return confirm('Hapus foto profil?')"
                                class="text-xs text-red-600 hover:underline">
                            Hapus Foto
                        </button>
                    </form>
                @endif

            </div>

            {{-- ============================================ --}}
            {{-- PENEMPATAN (READ-ONLY) --}}
            {{-- ============================================ --}}

            <div class="bg-white rounded-2xl border border-slate-200 p-6">

                <div class="flex items-center gap-2 mb-4">
                    <i data-lucide="map-pin" class="w-5 h-5 text-slate-700"></i>
                    <h2 class="font-semibold text-slate-900">Penempatan Saya</h2>
                </div>

                @if($penempatan->isEmpty())

                    <p class="text-sm text-slate-500 italic text-center py-6">
                        Belum ada penempatan.
                    </p>

                @else

                    <div class="space-y-3">
                        @foreach($penempatan as $p)
                            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">

                                <p class="text-sm font-semibold text-slate-900">
                                    {{ $p->lineProduksi->nama_line_produksi ?? '-' }}
                                </p>

                                <p class="text-xs text-slate-500 mt-1">
                                    <span class="font-medium">Gedung:</span>
                                    {{ $p->lineProduksi->gedung->nama_gedung ?? '-' }}
                                </p>

                                @if(isset($p->shift) && $p->shift)
                                    <p class="text-xs text-slate-500">
                                        <span class="font-medium">Shift:</span>
                                        {{ $p->shift->nama_shift ?? '-' }}
                                    </p>
                                @endif

                                @if(isset($p->tipe))
                                    <p class="text-xs text-slate-500">
                                        <span class="font-medium">Tipe:</span>
                                        {{ ucfirst($p->tipe) }}
                                    </p>
                                @endif

                                <p class="text-xs text-slate-500">
                                    <span class="font-medium">Bergabung:</span>
                                    {{ $p->tanggal_bergabung?->format('d M Y') ?? '-' }}
                                </p>

                            </div>
                        @endforeach
                    </div>

                @endif

                <p class="text-[11px] text-slate-400 mt-4 leading-relaxed">
                    ℹ️ Untuk mengubah penempatan, hubungi <strong>Data Entry</strong> 

            </div>

        </div>

        {{-- ============================================ --}}
        {{-- KOLOM KANAN: DATA DIRI & KEAMANAN --}}
        {{-- ============================================ --}}

        <div class="lg:col-span-2 space-y-6">

            {{-- DATA DIRI --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">

                <div class="flex items-center gap-2 mb-1">
                    <i data-lucide="user-round" class="w-5 h-5 text-slate-700"></i>
                    <h2 class="font-semibold text-slate-900">Data Diri</h2>
                </div>

                <p class="text-xs text-slate-500 mb-5">
                    NIK tidak dapat diubah. Hubungi admin jika ada kesalahan.
                </p>

                <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                        {{-- NIK (READ-ONLY) --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">NIK</label>
                            <input type="text" value="{{ $user->nik }}" disabled
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl
                                          bg-slate-100 border border-slate-200
                                          text-slate-500 cursor-not-allowed">
                        </div>

                        {{-- EMAIL --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Email
                            </label>
                            <input type="email" name="email"
                                   value="{{ old('email', $user->email) }}"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl
                                          bg-white border border-slate-200
                                          focus:border-slate-900 focus:ring-1 focus:ring-slate-900
                                          outline-none transition">
                            @error('email')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- NOMOR TELEPON --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Nomor Telepon
                            </label>
                            <input type="text" name="nomor_telepon"
                                   value="{{ old('nomor_telepon', $user->nomor_telepon) }}"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl
                                          bg-white border border-slate-200
                                          focus:border-slate-900 focus:ring-1 focus:ring-slate-900
                                          outline-none transition">
                            @error('nomor_telepon')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- TANGGAL LAHIR --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Tanggal Lahir
                            </label>
                            <input type="date" name="tanggal_lahir"
                                   value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl
                                          bg-white border border-slate-200
                                          focus:border-slate-900 focus:ring-1 focus:ring-slate-900
                                          outline-none transition">
                            @error('tanggal_lahir')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- KOTA LAHIR --}}
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1.5">
                                Kota Lahir
                            </label>
                            <input type="text" name="kota_lahir"
                                   value="{{ old('kota_lahir', $user->kota_lahir) }}"
                                   class="w-full px-3.5 py-2.5 text-sm rounded-xl
                                          bg-white border border-slate-200
                                          focus:border-slate-900 focus:ring-1 focus:ring-slate-900
                                          outline-none transition">
                            @error('kota_lahir')
                                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                    </div>

                    <button type="submit"
                            class="inline-flex items-center gap-2
                                   bg-slate-900 text-white px-4 py-2.5 rounded-xl
                                   text-sm font-medium hover:bg-slate-800 transition">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Simpan Perubahan
                    </button>

                </form>

            </div>

            {{-- KEAMANAN --}}
            <div class="bg-white rounded-2xl border border-slate-200 p-6">

                <div class="flex items-center gap-2 mb-1">
                    <i data-lucide="shield-check" class="w-5 h-5 text-slate-700"></i>
                    <h2 class="font-semibold text-slate-900">Keamanan</h2>
                </div>

                <p class="text-xs text-slate-500 mb-5">
                    Ubah password akun Anda secara berkala untuk menjaga keamanan.
                </p>

                <a href="{{ route('profile.password') }}"
                   class="inline-flex items-center gap-2
                          bg-amber-100 text-amber-800 px-4 py-2.5 rounded-xl
                          text-sm font-medium hover:bg-amber-200 transition">
                    <i data-lucide="lock" class="w-4 h-4"></i>
                    Ganti Password
                </a>

            </div>

        </div>

    </div>

</div>

@endsection