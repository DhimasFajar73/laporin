@extends('layouts.app')

@section('title', 'Rotasi Shift')
@section('heading', 'Rotasi Shift')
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
                    <i data-lucide="calendar-clock" class="h-3.5 w-3.5"></i>
                    {{ $jadwal->total() }} jadwal terdaftar
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Rotasi Shift
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base">
                    Atur jadwal, interval, urutan shift, dan tanggal mulai rotasi.
                </p>
            </div>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- FORM TAMBAH JADWAL                            --}}
    {{-- ============================================ --}}
    @if(auth()->user()->hasPermission('shift_rotation.create'))
        <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/50 px-4 py-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                        <i data-lucide="calendar-plus" class="h-5 w-5 text-brand-300"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900">Tambah Jadwal Rotasi</h3>
                        <p class="text-sm text-slate-500">Buat jadwal rotasi baru dan tentukan urutan shift.</p>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('master.shift-rotation.store') }}">
                @csrf
                <div class="p-4 sm:p-6 lg:p-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        
                        {{-- NAMA JADWAL --}}
                        <div>
                            <label for="nama_jadwal" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Jadwal <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i data-lucide="type" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" id="nama_jadwal" name="nama_jadwal" maxlength="255" value="{{ old('nama_jadwal') }}" placeholder="Contoh: Rotasi Tim Produksi" required
                                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            </div>
                        </div>

                        {{-- INTERVAL HARI --}}
                        <div>
                            <label for="interval_hari" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Interval Rotasi (hari) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i data-lucide="refresh-cw" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                <input type="number" id="interval_hari" name="interval_hari" min="1" value="{{ old('interval_hari', 7) }}" required
                                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            </div>
                            <p class="mt-2 text-xs text-slate-400">Contoh: 7 berarti berganti shift setiap 7 hari.</p>
                        </div>

                        {{-- TANGGAL MULAI --}}
                        <div>
                            <label for="tanggal_mulai" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal Mulai Jadwal <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i data-lucide="calendar" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ old('tanggal_mulai') }}" required
                                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            </div>
                        </div>

                        {{-- STATUS --}}
                        <div>
                            <label for="status_aktif" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status Jadwal <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i data-lucide="activity" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                                <select id="status_aktif" name="status_aktif" required
                                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                    <option value="1" {{ old('status_aktif', '1') == '1' ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ old('status_aktif') === '0' ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            </div>
                        </div>

                        {{-- URUTAN SHIFT (FULL WIDTH) --}}
                        <div class="md:col-span-2">
                            <label class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">Urutan Shift</label>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                {{-- Pilih Shift --}}
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="mb-3 text-xs font-medium text-slate-500">1. Centang shift yang akan digunakan.</p>
                                    <div id="pilihan-shift" class="space-y-2 max-h-[300px] overflow-y-auto pr-2">
                                        @foreach($shifts as $shift)
                                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-white p-3 transition hover:border-slate-300 hover:bg-slate-50">
                                                <input type="checkbox" class="pilih-shift h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-900" 
                                                       value="{{ $shift->id_shift }}" data-nama="{{ $shift->nama_shift }}" data-jam="{{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }}"
                                                       @checked(in_array((string) $shift->id_shift, array_map('strval', old('urutan_shift', []))))>
                                                <span class="text-sm font-semibold text-slate-700">
                                                    {{ $shift->nama_shift }}
                                                    <span class="block text-[11px] font-normal text-slate-500">({{ substr($shift->jam_mulai, 0, 5) }}–{{ substr($shift->jam_selesai, 0, 5) }})</span>
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Urutan Terpilih --}}
                                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                                    <p class="mb-3 text-xs font-medium text-slate-500">2. Atur urutan rotasi dengan tombol panah.</p>
                                    <ol id="urutan-shift-terpilih" class="space-y-2">
                                        <li id="urutan-kosong" class="rounded-lg border border-dashed border-slate-300 bg-white p-4 text-center text-xs text-slate-400">
                                            Belum ada shift yang dipilih.
                                        </li>
                                    </ol>
                                </div>
                            </div>
                            
                            <div id="input-urutan-shift"></div>
                            <p class="mt-3 text-xs text-slate-500"><i data-lucide="info" class="inline h-3 w-3"></i> Shift pada urutan pertama akan digunakan terlebih dahulu.</p>
                        </div>

                    </div>
                </div>

                <div class="border-t border-slate-100 bg-slate-50 px-4 py-4 sm:px-6 lg:px-8 flex justify-end">
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white shadow-lg shadow-slate-900/15 transition hover:-translate-y-0.5 hover:bg-slate-800">
                        <i data-lucide="save" class="h-4 w-4 text-brand-300"></i>
                        <span>Simpan Jadwal</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    {{-- ============================================ --}}
    {{-- TABEL DAFTAR JADWAL                           --}}
    {{-- ============================================ --}}
    <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">
            <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                <table class="w-full min-w-[900px] text-sm sm:min-w-0">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Nama Jadwal</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Interval</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Urutan Shift</th>
                            <th class="px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Tanggal Mulai</th>
                            <th class="px-4 py-3 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Anggota</th>
                            <th class="px-4 py-3 text-center text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwal as $item)
                            <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                            <i data-lucide="calendar-clock" class="h-5 w-5"></i>
                                        </div>
                                        <span class="font-semibold text-slate-900">{{ $item->nama_jadwal }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700">
                                        <i data-lucide="refresh-cw" class="h-3.5 w-3.5 text-slate-400"></i>
                                        {{ $item->interval_hari }} hari
                                    </span>
                                </td>
                                <td class="px-4 py-4 align-middle">
                                    <div class="flex flex-col gap-1">
                                        @foreach($item->urutan_shift ?? [] as $index => $idShift)
                                            @php $namaShift = $shifts->firstWhere('id_shift', (int) $idShift); @endphp
                                            <div class="flex items-center gap-2 text-xs text-slate-600">
                                                <span class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-200 text-[9px] font-bold text-slate-600">{{ $index + 1 }}</span>
                                                {{ $namaShift?->nama_shift ?? 'Shift ID '.$idShift }}
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-4 align-middle whitespace-nowrap text-slate-600">
                                    {{ \Carbon\Carbon::parse($item->tanggal_mulai)->format('d-m-Y') }}
                                </td>
                                <td class="px-4 py-4 align-middle text-center">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-[10px] font-semibold text-blue-700">
                                        <i data-lucide="users" class="h-3 w-3"></i>
                                        {{ $item->anggota->count() }} Orang
                                    </span>
                                </td>
                                <td class="px-4 py-4 align-middle text-center">
                                    @if($item->status_aktif)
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
                                        <a href="{{ route('master.shift-rotation.anggota', $item) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                                            <i data-lucide="users" class="h-3 w-3"></i>
                                            <span>Kelola Anggota</span>
                                        </a>
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-14 text-center">
                                    <div class="flex flex-col items-center gap-2 text-slate-400">
                                        <span class="flex h-16 w-16 items-center justify-center rounded-3xl bg-slate-50">
                                            <i data-lucide="calendar-x" class="h-8 w-8"></i>
                                        </span>
                                        <p class="text-sm">Belum ada jadwal rotasi shift.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- PAGINATION --}}
            @if($jadwal->hasPages())
                <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-slate-500">
                        Menampilkan <span class="font-semibold text-slate-700">{{ $jadwal->firstItem() ?? 0 }}</span>
                        sampai <span class="font-semibold text-slate-700">{{ $jadwal->lastItem() ?? 0 }}</span>
                        dari <span class="font-semibold text-slate-700">{{ $jadwal->total() }}</span> jadwal
                    </p>
                    <nav class="flex flex-wrap items-center gap-2">
                        @if($jadwal->onFirstPage())
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </span>
                        @else
                            <a href="{{ $jadwal->previousPageUrl() }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </a>
                        @endif
                        <div class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5">
                            <span class="text-xs text-slate-500">Hal</span>
                            <input type="number" id="page-input" value="{{ $jadwal->currentPage() }}" min="1" max="{{ $jadwal->lastPage() }}"
                                   onkeypress="if(event.key === 'Enter') { event.preventDefault(); goToPage(this.value, {{ $jadwal->lastPage() }}); }"
                                   class="w-12 border-0 bg-transparent p-0 text-center text-xs font-bold text-slate-900 focus:outline-none focus:ring-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                            <span class="text-xs text-slate-500">dari {{ $jadwal->lastPage() }}</span>
                            <button type="button" onclick="goToPage(document.getElementById('page-input').value, {{ $jadwal->lastPage() }})" class="ml-1 rounded-lg bg-slate-100 p-1 text-slate-600 hover:bg-slate-200 hover:text-slate-900 transition">
                                <i data-lucide="corner-down-left" class="h-3 w-3"></i>
                            </button>
                        </div>
                        @if($jadwal->hasMorePages())
                            <a href="{{ $jadwal->nextPageUrl() }}" class="inline-flex items-center justify-center rounded-xl bg-slate-900 px-3 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </a>
                        @else
                            <span class="inline-flex cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-400">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </span>
                        @endif
                    </nav>
                </div>
            @endif
        </div>
    </section>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
    <script>
        function goToPage(page, maxPage) {
            let targetPage = parseInt(page);
            if (isNaN(targetPage) || targetPage < 1) targetPage = 1;
            if (targetPage > maxPage) targetPage = maxPage;
            const url = new URL(window.location.href);
            url.searchParams.set('page', targetPage);
            window.location.href = url.toString();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const pilihanShift = document.getElementById('pilihan-shift');
            if(!pilihanShift) return; // Berhenti jika form tidak ada (tidak punya akses create)

            const daftarUrutan = document.getElementById('urutan-shift-terpilih');
            const inputUrutan = document.getElementById('input-urutan-shift');
            const form = pilihanShift.closest('form');

            let urutan = [];
            const checkboxShift = Array.from(pilihanShift.querySelectorAll('.pilih-shift'));
            const pilihanLama = checkboxShift.filter(c => c.checked).map(c => c.value);
            urutan = pilihanLama;

            function renderUrutan() {
                daftarUrutan.innerHTML = '';
                inputUrutan.innerHTML = '';

                if (urutan.length === 0) {
                    const kosong = document.createElement('li');
                    kosong.id = 'urutan-kosong';
                    kosong.className = 'rounded-lg border border-dashed border-slate-300 bg-white p-4 text-center text-xs text-slate-400';
                    kosong.textContent = 'Belum ada shift yang dipilih.';
                    daftarUrutan.appendChild(kosong);
                }

                urutan.forEach((idShift, index) => {
                    const checkbox = checkboxShift.find(item => item.value === idShift);
                    if (!checkbox) return;

                    const item = document.createElement('li');
                    item.className = 'flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-3 shadow-sm';

                    const info = document.createElement('div');
                    const nama = document.createElement('p');
                    nama.className = 'text-sm font-semibold text-slate-900';
                    nama.textContent = (index + 1) + '. ' + checkbox.dataset.nama;

                    const jam = document.createElement('p');
                    jam.className = 'text-[11px] text-slate-500';
                    jam.textContent = checkbox.dataset.jam;
                    info.append(nama, jam);

                    const tombol = document.createElement('div');
                    tombol.className = 'flex gap-1 shrink-0';

                    [
                        { label: '↑', tujuan: index - 1, teks: 'Naikkan urutan' },
                        { label: '↓', tujuan: index + 1, teks: 'Turunkan urutan' }
                    ].forEach(aksi => {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.textContent = aksi.label;
                        button.title = aksi.teks;
                        button.className = 'flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 text-sm font-bold text-slate-600 transition hover:bg-slate-200';
                        button.disabled = aksi.tujuan < 0 || aksi.tujuan >= urutan.length;

                        if (button.disabled) {
                            button.classList.add('opacity-40', 'cursor-not-allowed');
                        }

                        button.addEventListener('click', function () {
                            const sementara = urutan[index];
                            urutan[index] = urutan[aksi.tujuan];
                            urutan[aksi.tujuan] = sementara;
                            renderUrutan();
                        });
                        tombol.appendChild(button);
                    });

                    item.append(info, tombol);
                    daftarUrutan.appendChild(item);

                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'urutan_shift[]';
                    hidden.value = idShift;
                    inputUrutan.appendChild(hidden);
                });

                checkboxShift.forEach(checkbox => {
                    checkbox.checked = urutan.includes(checkbox.value);
                });
            }

            checkboxShift.forEach(checkbox => {
                checkbox.addEventListener('change', function () {
                    if (this.checked) {
                        if (!urutan.includes(this.value)) urutan.push(this.value);
                    } else {
                        urutan = urutan.filter(id => id !== this.value);
                    }
                    renderUrutan();
                });
            });

            form.addEventListener('submit', function (event) {
                if (urutan.length === 0) {
                    event.preventDefault();
                    alert('Pilih minimal satu shift untuk urutan rotasi.');
                }
            });

            renderUrutan();
        });
    </script>
@endpush