@extends('layouts.app')

@section('title', 'Profil Saya')
@section('heading', 'Profil Saya')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="-20" class="pointer-events-none absolute left-10 top-10 h-32 w-32 rounded-full bg-purple-200/40 blur-2xl"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="user-round" class="h-3.5 w-3.5"></i>
                    Pengaturan Akun
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Profil Saya
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Kelola foto profil, data pribadi, penempatan, dan keamanan akun Anda.
                </p>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- ============================================ --}}
        {{-- KOLOM KIRI: FOTO PROFIL & PENEMPATAN          --}}
        {{-- ============================================ --}}
        <div class="lg:col-span-1 space-y-6">

            {{-- FOTO PROFIL --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                            <i data-lucide="camera" class="h-5 w-5 text-brand-300"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Foto Profil</h3>
                            <p class="text-sm text-slate-500">Perbarui foto Anda.</p>
                        </div>
                    </div>
                </div>
                <div class="p-6 text-center">
                    <div class="flex justify-center mb-5">
                        <div class="relative">
                            <x-avatar :user="$user" size="xl" class="ring-4 ring-white shadow-lg" />
                        </div>
                    </div>

                    <form action="{{ route('profile.foto.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div class="relative">
                            <input type="file" name="foto_profil" accept="image/*" required
                                   class="block w-full text-xs text-slate-600
                                          file:mr-3 file:py-2.5 file:px-4 file:rounded-xl file:border-0
                                          file:text-xs file:font-semibold
                                          file:bg-slate-100 file:text-slate-700
                                          hover:file:bg-slate-200 cursor-pointer border border-slate-200 rounded-xl bg-slate-50 transition focus:outline-none focus:ring-1 focus:ring-slate-900">
                        </div>
                        @error('foto_profil')
                            <p class="text-red-500 text-xs font-medium">{{ $message }}</p>
                        @enderror
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                            <i data-lucide="upload" class="h-4 w-4 text-brand-300"></i>
                            <span>Upload Foto</span>
                        </button>
                    </form>

                    @if($user->foto_profil)
                        <form action="{{ route('profile.foto.delete') }}" method="POST" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button onclick="return confirm('Hapus foto profil?')" class="text-xs font-semibold text-red-600 hover:text-red-700 hover:underline transition">
                                Hapus Foto
                            </button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- PENEMPATAN (READ-ONLY) --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                            <i data-lucide="map-pin" class="h-5 w-5 text-brand-300"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Penempatan Saya</h3>
                            <p class="text-sm text-slate-500">Informasi lokasi kerja.</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-6">
                    @if($penempatan->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center">
                            <p class="text-sm font-medium text-slate-500">Belum ada penempatan.</p>
                        </div>
                    @else
                        <div class="space-y-3">
                            @foreach($penempatan as $p)
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    {{-- FIX: Gunakan $p->line --}}
                                    <p class="text-sm font-bold text-slate-900">{{ $p->line->nama_line_produksi ?? '-' }}</p>
                                    <div class="mt-2 space-y-1.5 text-xs text-slate-600">
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="building-2" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i>
                                            <span>{{ $p->line->gedung->nama_gedung ?? '-' }}</span>
                                        </div>
                                        @if(isset($p->shift) && $p->shift)
                                            <div class="flex items-center gap-1.5">
                                                <i data-lucide="clock" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i>
                                                <span>Shift: {{ $p->shift->nama_shift ?? '-' }}</span>
                                            </div>
                                        @endif
                                        @if(isset($p->tipe))
                                            <div class="flex items-center gap-1.5">
                                                <i data-lucide="briefcase" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i>
                                                <span>Tipe: {{ ucfirst($p->tipe) }}</span>
                                            </div>
                                        @endif
                                        <div class="flex items-center gap-1.5">
                                            <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400 shrink-0"></i>
                                            <span>Bergabung: {{ $p->tanggal_bergabung?->format('d M Y') ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="mt-4 rounded-xl border border-blue-100 bg-blue-50 p-3 text-[11px] leading-relaxed text-blue-800">
                        <i data-lucide="info" class="inline h-3 w-3 mr-1"></i>
                        Untuk mengubah penempatan, silakan hubungi <strong>Data Entry</strong>.
                    </div>
                </div>
            </section>

        </div>

        {{-- ============================================ --}}
        {{-- KOLOM KANAN: DATA DIRI & KEAMANAN             --}}
        {{-- ============================================ --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- DATA DIRI --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                            <i data-lucide="user-round" class="h-5 w-5 text-brand-300"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Data Diri</h3>
                            <p class="text-sm text-slate-500">NIK tidak dapat diubah. Hubungi admin jika ada kesalahan.</p>
                        </div>
                    </div>
                </div>
                
                <form action="{{ route('profile.update') }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="p-4 sm:p-6 lg:p-8">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            
                            {{-- NIK (READ-ONLY) --}}
                            <div class="sm:col-span-2">
                                <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">NIK</label>
                                <div class="relative">
                                    <i data-lucide="id-card" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="text" value="{{ $user->nik }}" disabled
                                           class="w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100 py-3 pl-11 pr-4 text-sm font-semibold text-slate-500">
                                </div>
                            </div>

                            {{-- EMAIL --}}
                            <div>
                                <label for="email" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Email</label>
                                <div class="relative">
                                    <i data-lucide="mail" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                                @error('email')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- NOMOR TELEPON --}}
                            <div>
                                <label for="nomor_telepon" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Nomor Telepon</label>
                                <div class="relative">
                                    <i data-lucide="phone" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="text" name="nomor_telepon" id="nomor_telepon" value="{{ old('nomor_telepon', $user->nomor_telepon) }}"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                                @error('nomor_telepon')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- TANGGAL LAHIR --}}
                            <div>
                                <label for="tanggal_lahir" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Lahir</label>
                                <div class="relative">
                                    <i data-lucide="calendar" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="date" name="tanggal_lahir" id="tanggal_lahir" value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                                @error('tanggal_lahir')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- KOTA LAHIR --}}
                            <div>
                                <label for="kota_lahir" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Kota Lahir</label>
                                <div class="relative">
                                    <i data-lucide="map-pin" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="text" name="kota_lahir" id="kota_lahir" value="{{ old('kota_lahir', $user->kota_lahir) }}"
                                           class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                                @error('kota_lahir')
                                    <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>
                    </div>

                    <div class="border-t border-slate-100 bg-slate-50 px-4 py-4 sm:px-6 lg:px-8 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                            <i data-lucide="save" class="h-4 w-4 text-brand-300"></i>
                            <span>Simpan Perubahan</span>
                        </button>
                    </div>
                </form>
            </section>

            {{-- KEAMANAN --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
                <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                            <i data-lucide="shield-check" class="h-5 w-5 text-brand-300"></i>
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Keamanan Akun</h3>
                            <p class="text-sm text-slate-500">Ubah password akun Anda secara berkala.</p>
                        </div>
                    </div>
                </div>
                <div class="p-4 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <p class="text-sm text-slate-600">Pastikan akun Anda menggunakan password yang kuat dan unik.</p>
                    <a href="{{ route('profile.password') }}"
                       class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-5 py-2.5 text-sm font-semibold text-amber-700 transition hover:bg-amber-100">
                        <i data-lucide="lock" class="h-4 w-4"></i>
                        <span>Ganti Password</span>
                    </a>
                </div>
            </section>

        </div>

    </div>

</div>
@endsection

@push('scripts')
    @include('partials.motion')
@endpush