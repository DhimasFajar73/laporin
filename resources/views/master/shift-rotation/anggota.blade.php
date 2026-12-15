@extends('layouts.app')

@section('title', 'Kelola Anggota Rotasi')
@section('heading', 'Kelola Anggota Rotasi')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

<div class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <i data-lucide="users" class="h-3.5 w-3.5"></i>
                    {{ $jadwal->anggota->count() }} Orang
                </div>

                <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    {{ $jadwal->nama_jadwal }}
                </h2>
                <p class="mt-3 text-sm text-slate-500 sm:text-base">
                    Interval rotasi: <strong>{{ $jadwal->interval_hari }} hari</strong> · Tanggal mulai: {{ \Carbon\Carbon::parse($jadwal->tanggal_mulai)->format('d M Y') }}
                </p>
            </div>

            <a href="{{ route('master.shift-rotation.index') }}"
               class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:-translate-y-0.5 hover:bg-slate-50 lg:self-auto">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                <span>Kembali</span>
            </a>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- LIST ANGGOTA TERDAFTAR                        --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">
            <div class="mb-4 flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                    <i data-lucide="list" class="h-5 w-5 text-brand-300"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-900">Anggota Terdaftar</h3>
                    <p class="text-sm text-slate-500">Daftar karyawan yang termasuk dalam jadwal rotasi ini.</p>
                </div>
            </div>

            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="table-standard w-full min-w-[800px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama Karyawan</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Role</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Mulai Rotasi</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Shift Sekarang</th>
                            <th class="px-4 py-3 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwal->anggota as $anggota)
                            @php
                                $shift = $shiftSekarang[$anggota->id_anggota_rotasi] ?? null;
                            @endphp
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-sm font-semibold text-white">
                                            {{ strtoupper(substr($anggota->user->nama_user ?? '?', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-slate-900">{{ $anggota->user->nama_user ?? '-' }}</div>
                                            <div class="text-xs text-slate-500 font-mono">NIK: {{ $anggota->user->nik ?? '-' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-700">
                                        {{ $anggota->user->role?->nama_role ?? '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 align-middle whitespace-nowrap text-slate-600">
                                    {{ \Carbon\Carbon::parse($anggota->tanggal_mulai_rotasi)->format('d M Y') }}
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    @if(!$anggota->user?->status_aktif)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">
                                            User Nonaktif
                                        </span>
                                    @elseif($shift)
                                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10px] font-semibold text-white" style="background-color: {{ $shift->warna ?? '#6366f1' }};">
                                            {{ $shift->nama_shift }}
                                        </span>
                                        <div class="mt-1 text-[10px] text-slate-500">
                                            {{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}
                                        </div>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-500">
                                            Belum mulai
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 align-middle text-center">
                                    @if($anggota->status_aktif)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 align-middle text-right">
                                    @if(auth()->user()->hasPermission('shift_rotation.assign'))
                                        <form action="{{ route('master.shift-rotation.anggota.destroy', [$jadwal, $anggota]) }}" method="POST" onsubmit="return confirm('Hapus {{ $anggota->user->nama_user ?? 'anggota ini' }} dari grup rotasi?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-xl border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                                <i data-lucide="trash-2" class="h-3 w-3"></i>
                                                <span>Hapus</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="users" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada anggota di grup ini. Tambahkan karyawan di form bawah.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- FORM TAMBAH ANGGOTA                           --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('shift_rotation.assign'))
        <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="user-plus" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Tambah Anggota Baru</h3>
                        <p class="text-sm text-slate-500">Pilih karyawan untuk dimasukkan ke dalam jadwal rotasi ini.</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('master.shift-rotation.anggota.store', $jadwal) }}" method="POST">
                @csrf

                <div class="p-4 sm:p-6 lg:p-8">
                    @if($users->isEmpty())
                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-slate-500">
                            Semua karyawan aktif sudah terdaftar di grup ini.
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            
                            {{-- KOLOM KIRI: PENCARIAN & INFO --}}
                            <div class="md:col-span-1 space-y-4">
                                <div>
                                    <label for="cari-karyawan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Cari Karyawan</label>
                                    <div class="relative">
                                        <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                        <input type="text" id="cari-karyawan" placeholder="Ketik nama, NIK, atau role..." autocomplete="off"
                                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    </div>
                                    <p class="mt-2 text-[11px] text-slate-400">Contoh: <code class="bg-slate-100 px-1 py-0.5 rounded">kamael</code> · <code class="bg-slate-100 px-1 py-0.5 rounded">EPE14127</code> · <code class="bg-slate-100 px-1 py-0.5 rounded">operator</code></p>
                                </div>

                                <div class="rounded-xl border border-blue-100 bg-blue-50 p-4">
                                    <p class="text-xs font-semibold text-blue-800 mb-1">Urutan default:</p>
                                    <p class="text-[11px] text-blue-700 leading-relaxed">Operator → Leader Area → Teknisi → Maintenance Support → Data Entry → CEO → Lainnya</p>
                                </div>

                                <div class="pt-2">
                                    <label for="tanggal_mulai_rotasi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Mulai Rotasi <span class="text-red-500">*</span></label>
                                    <div class="relative">
                                        <i data-lucide="calendar" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                        <input type="date" id="tanggal_mulai_rotasi" name="tanggal_mulai_rotasi" value="{{ old('tanggal_mulai_rotasi', now()->format('Y-m-d')) }}" required
                                               class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    </div>
                                    @error('tanggal_mulai_rotasi')
                                        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>

                            {{-- KOLOM KANAN: DAFTAR KARYAWAN --}}
                            <div class="md:col-span-2 flex flex-col h-full">
                                <div class="mb-2 flex items-center justify-between">
                                    <label class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pilih Karyawan</label>
                                    <div class="flex items-center gap-2 rounded-lg bg-slate-100 px-3 py-1.5 cursor-pointer">
                                        <input type="checkbox" id="pilih-semua" class="h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 cursor-pointer">
                                        <label for="pilih-semua" class="cursor-pointer text-xs font-semibold text-slate-700">Pilih Semua (yang tampil)</label>
                                    </div>
                                </div>

                                <div id="daftar-karyawan" class="flex-1 overflow-y-auto rounded-xl border border-slate-200 bg-slate-50/50 p-2" style="max-height: 400px;">
                                    @foreach($users as $user)
                                        @php
                                            $nama = $user->nama_user ?? '';
                                            $nik = $user->nik ?? '';
                                            $role = $user->role?->nama_role ?? '';
                                            $prioritasRole = match (strtolower($role)) {
                                                'operator' => 1, 'leader area' => 2, 'teknisi' => 3, 'maintenance support' => 4,
                                                'data entry' => 5, 'ceo' => 6, default => 99,
                                            };
                                            $haystack = strtolower(trim($nama . ' ' . $nik . ' ' . $role));
                                        @endphp
                                        <label class="karyawan-item flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-white p-3 mb-2 transition hover:border-slate-300 hover:bg-slate-50"
                                               data-search="{{ $haystack }}" data-prioritas="{{ $prioritasRole }}" data-nama="{{ strtolower($nama) }}">
                                            <input type="checkbox" name="id_user[]" value="{{ $user->id_user }}" class="pilih-karyawan h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900 cursor-pointer" @checked(in_array($user->id_user, old('id_user', [])))>
                                            <div class="flex-1 min-w-0">
                                                <div class="font-semibold text-sm text-slate-900">{{ $nama }}</div>
                                                <div class="text-xs text-slate-500">NIK: <span class="font-mono">{{ $nik ?: '-' }}</span> · {{ $role ?: 'Tanpa Role' }}</div>
                                            </div>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-semibold text-slate-600 whitespace-nowrap">{{ $role ?: '-' }}</span>
                                        </label>
                                    @endforeach

                                    <div id="tidak-ada-hasil" class="hidden py-10 text-center text-sm text-slate-400">
                                        Tidak ada karyawan yang cocok dengan pencarian.
                                    </div>
                                </div>

                                @error('id_user')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                                @error('id_user.*')
                                    <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    @endif
                </div>

                @if(!$users->isEmpty())
                    <div class="border-t border-slate-100 bg-slate-50 px-4 py-4 sm:px-6 lg:px-8 flex items-center justify-between">
                        <div class="text-sm text-slate-500">
                            <span id="jumlah-terpilih" class="font-bold text-slate-900">0</span> karyawan dipilih
                        </div>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                            <i data-lucide="plus" class="h-4 w-4 text-brand-300"></i>
                            <span>Tambah <span id="tombol-jumlah">0</span> ke Grup</span>
                        </button>
                    </div>
                @endif
            </form>
        </section>
    @endif

</div>
@endsection

@push('scripts')
    @include('partials.motion')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const pilihSemua = document.getElementById('pilih-semua');
            const cari = document.getElementById('cari-karyawan');
            const container = document.getElementById('daftar-karyawan');
            
            if(!pilihSemua || !cari || !container) return;

            const tidakAdaHasil = document.getElementById('tidak-ada-hasil');
            const jumlahTerpilih = document.getElementById('jumlah-terpilih');
            const tombolJumlah = document.getElementById('tombol-jumlah');

            let items = Array.from(container.querySelectorAll('.karyawan-item'));

            // Sortir elemen berdasarkan prioritas role
            items.sort((a, b) => {
                const pA = parseInt(a.dataset.prioritas || '99', 10);
                const pB = parseInt(b.dataset.prioritas || '99', 10);
                if (pA !== pB) return pA - pB;
                return (a.dataset.nama || '').localeCompare(b.dataset.nama || '');
            });

            items.forEach(item => container.insertBefore(item, tidakAdaHasil));

            const checkboxes = Array.from(container.querySelectorAll('.pilih-karyawan'));

            function updateCount() {
                const total = checkboxes.filter(c => c.checked).length;
                if(jumlahTerpilih) jumlahTerpilih.textContent = total;
                if(tombolJumlah) tombolJumlah.textContent = total;

                const terlihat = checkboxes.filter(c => {
                    const item = c.closest('.karyawan-item');
                    return item && item.style.display !== 'none';
                });
                const terpilihTerlihat = terlihat.filter(c => c.checked).length;

                if (terlihat.length === 0 || terpilihTerlihat === 0) {
                    pilihSemua.checked = false;
                    pilihSemua.indeterminate = false;
                } else if (terpilihTerlihat === terlihat.length) {
                    pilihSemua.checked = true;
                    pilihSemua.indeterminate = false;
                } else {
                    pilihSemua.checked = false;
                    pilihSemua.indeterminate = true;
                }
            }

            function filterItems() {
                const q = cari.value.toLowerCase().trim();
                const tokens = q.split(/\s+/).filter(Boolean);
                let jumlahTerlihat = 0;

                items.forEach(item => {
                    const haystack = item.dataset.search || '';
                    const cocok = tokens.every(t => haystack.includes(t));
                    if (cocok) {
                        item.style.display = 'flex';
                        jumlahTerlihat++;
                    } else {
                        item.style.display = 'none';
                    }
                });

                if(tidakAdaHasil) tidakAdaHasil.style.display = jumlahTerlihat === 0 ? 'block' : 'none';
                updateCount();
            }

            checkboxes.forEach(cb => cb.addEventListener('change', updateCount));

            pilihSemua.addEventListener('change', function () {
                checkboxes.forEach(cb => {
                    const item = cb.closest('.karyawan-item');
                    if (item && item.style.display !== 'none') {
                        cb.checked = pilihSemua.checked;
                    }
                });
                updateCount();
            });

            cari.addEventListener('input', filterItems);
            filterItems();
        });
    </script>
@endpush