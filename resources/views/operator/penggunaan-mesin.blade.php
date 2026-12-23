@extends('layouts.app')

@section('title', 'Penggunaan Mesin')
@section('heading', 'Penggunaan Mesin')
@section('hide_header', '1')
@section('bare_content', '1')

@section('content')

@php
    // Variabel ini otomatis didapat dari Controller (halaman())
    $listMesin = $daftarMesin ?? collect();
    $listShift = $daftarShift ?? collect();
    $shiftUser = $shiftUser ?? null; 
@endphp

<div x-data="operatorDashboard({
    sedangBekerja: {{ $penggunaanAktif ? 'true' : 'false' }},
    sesiAktif: {{ $penggunaanAktif ? json_encode($penggunaanAktif) : 'null' }},
    idShiftOtomatis: '{{ $shiftUser->id_shift ?? '' }}'
})" class="space-y-4 sm:space-y-5 lg:space-y-6">

    {{-- ============================================ --}}
    {{-- HERO                                          --}}
    {{-- ============================================ --}}
    <section class="relative overflow-hidden rounded-3xl border border-slate-200/70 bg-gradient-to-br from-white via-slate-50 to-blue-50/60 p-5 shadow-sm sm:p-8 lg:p-10">
        <div data-parallax="-40" class="pointer-events-none absolute -top-16 -right-10 h-56 w-56 rounded-full bg-blue-200/50 blur-3xl sm:h-72 sm:w-72"></div>
        <div data-parallax="30" class="pointer-events-none absolute -bottom-20 left-1/3 h-56 w-56 rounded-full bg-emerald-200/40 blur-3xl sm:h-72 sm:w-72"></div>

        <div class="relative z-10 flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <div data-reveal class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/70 px-3 py-1.5 text-xs font-medium text-slate-600 backdrop-blur-md">
                    <span class="relative flex h-2 w-2">
                        <span x-show="sedangBekerja" class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full" :class="sedangBekerja ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                    </span>
                    <span x-text="sedangBekerja ? 'Sedang bekerja' : 'Belum bekerja'"></span>
                </div>

                <h2 data-split class="mt-4 text-2xl font-extrabold leading-tight tracking-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    Penggunaan Mesin
                </h2>
                <p data-reveal class="mt-3 text-sm text-slate-500 sm:text-base"
                   x-text="sedangBekerja
                        ? 'Catat hasil produksi per jam selama sesi Anda berjalan.'
                        : 'Pilih mesin untuk memulai aktivitas produksi.'"></p>
            </div>

            {{-- Tombol check-out di hero saat bekerja --}}
            <button x-show="sedangBekerja" x-cloak data-reveal @click="checkOut"
                    class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-2xl bg-red-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-red-600/20 transition hover:-translate-y-0.5 hover:bg-red-700 lg:self-auto">
                <i data-lucide="square" class="h-4 w-4"></i>
                <span>Selesai (Check-out)</span>
            </button>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- STATE 1: BELUM BEKERJA                        --}}
    {{-- ============================================ --}}
    <section x-show="!sedangBekerja" x-cloak class="rounded-3xl border border-slate-200/70 bg-white shadow-sm">
        <div class="p-4 sm:p-6">
            <div class="mb-5 flex items-center gap-3">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                    <i data-lucide="play" class="h-5 w-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Mulai Sesi Kerja</h3>
                    <p class="text-xs text-slate-500">Mesin &amp; shift akan tercatat di sesi ini.</p>
                </div>
            </div>

            <form @submit.prevent="checkIn" class="rounded-2xl border border-slate-200 bg-slate-50/50 p-4 sm:p-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                    {{-- PILIH MESIN --}}
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Mesin</label>
                        <div class="relative">
                            <i data-lucide="cpu" class="pointer-events-none absolute left-4 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                            <select x-model="formCheckIn.id_mesin" required
                                    class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-2.5 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">-- Pilih Mesin --</option>
                                @forelse($listMesin as $m)
                                    @php
                                        $isBaik = $m->kondisi_mesin === 'baik';
                                        $statusTeks = match($m->kondisi_mesin) {
                                            'rusak_berat' => 'Rusak Berat',
                                            'maintenance' => 'Maintenance',
                                            default => 'Tidak Diketahui',
                                        };
                                    @endphp
                                    <option value="{{ $m->id_mesin }}" 
                                            {{ !$isBaik ? 'disabled' : '' }}
                                            class="{{ !$isBaik ? 'text-slate-400 bg-slate-50' : '' }}">
                                        {{ $m->nama_mesin }} ({{ $m->kode_mesin }}) 
                                        {{ !$isBaik ? ' — ⚠️ ' . $statusTeks : '' }}
                                    </option>
                                @empty
                                    <option value="" disabled>-- Tidak ada mesin di area Anda --</option>
                                @endforelse
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                        </div>
                    </div>

                    {{-- SHIFT --}}
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Shift</label>
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5">
                            <div class="flex items-center gap-2.5">
                                <i data-lucide="clock" class="h-4 w-4 text-emerald-600"></i>
                                <div>
                                    <p class="text-sm font-semibold text-slate-900">
                                        {{ $shiftUser->nama_shift ?? 'Shift Tidak Diketahui' }}
                                    </p>
                                    @if($shiftUser)
                                    <p class="text-[11px] text-emerald-700">
                                        {{ \Illuminate\Support\Str::of($shiftUser->jam_mulai)->substr(0,5) }}
                                        -
                                        {{ \Illuminate\Support\Str::of($shiftUser->jam_selesai)->substr(0,5) }}
                                    </p>
                                    @endif
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-emerald-700">
                                <i data-lucide="lock" class="h-3 w-3"></i> Otomatis
                            </span>
                        </div>
                        {{-- Hidden input untuk Alpine & Form --}}
                        <input type="hidden" x-model="formCheckIn.id_shift">
                    </div>
                </div>

                <div class="mt-5">
                    <button type="submit"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 sm:w-auto">
                        <i data-lucide="play" class="h-4 w-4"></i>
                        <span>Mulai Bekerja</span>
                    </button>
                </div>
            </form>
        </div>
    </section>

    {{-- ============================================ --}}
    {{-- STATE 2: SEDANG BEKERJA                       --}}
    {{-- ============================================ --}}
    <div x-show="sedangBekerja" x-cloak class="space-y-4 sm:space-y-5 lg:space-y-6">

        {{-- BANNER MESIN AKTIF + STATISTIK --}}
        <section class="rounded-3xl border border-slate-200/70 bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-slate-900 text-brand-300">
                        <i data-lucide="cpu" class="h-7 w-7"></i>
                    </div>
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Mesin Aktif
                        </span>
                        <p class="mt-1 text-lg font-bold text-slate-900" x-text="sesiAktif?.mesin?.nama_mesin"></p>
                        <p class="flex items-center gap-1.5 text-xs text-slate-500">
                            <i data-lucide="calendar" class="h-3.5 w-3.5 text-slate-400"></i>
                            Check-in: <span class="font-medium text-slate-700" x-text="formatWaktu(sesiAktif?.waktu_mulai)"></span>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3 lg:w-[28rem]">
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-3 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Output</p>
                        <p class="mt-1 text-xl font-extrabold text-slate-900" x-text="totalOutput"></p>
                    </div>
                    <div class="rounded-2xl border border-red-100 bg-red-50/60 p-3 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-red-500">Reject</p>
                        <p class="mt-1 text-xl font-extrabold text-red-600" x-text="totalReject"></p>
                    </div>
                    <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 p-3 text-center">
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-emerald-600">Yield</p>
                        <p class="mt-1 text-xl font-extrabold text-emerald-700" x-text="yieldPersen + '%'"></p>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-5 lg:gap-6">

            {{-- FORM INPUT PRODUKSI --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm lg:col-span-2">
                <div class="p-4 sm:p-6">
                    <div class="mb-5 flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                            <i data-lucide="clipboard-edit" class="h-5 w-5"></i>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">Input Hasil Produksi</h3>
                    </div>

                    <form @submit.prevent="submitProduksi" class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/50 p-4">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jam Mulai</label>
                                <input type="datetime-local" x-model="formProduksi.jam_mulai" required
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jam Selesai</label>
                                <input type="datetime-local" x-model="formProduksi.jam_selesai" required
                                       class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-xs text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jumlah Output</label>
                                <div class="relative">
                                    <i data-lucide="package-check" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                    <input type="number" x-model="formProduksi.jumlah_output" min="0" required
                                           class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                            </div>
                            <div>
                                <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jumlah Reject</label>
                                <div class="relative">
                                    <i data-lucide="package-x" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-red-400"></i>
                                    <input type="number" x-model="formProduksi.jumlah_reject" min="0" required
                                           class="w-full rounded-xl border border-slate-200 bg-white py-2.5 pl-9 pr-3 text-sm font-semibold text-red-600 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-[10px] font-semibold uppercase tracking-wider text-slate-500">Keterangan (Opsional)</label>
                            <textarea x-model="formProduksi.keterangan" rows="2" placeholder="Catatan tambahan..."
                                      class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900"></textarea>
                        </div>

                        <button type="submit"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                            <i data-lucide="save" class="h-4 w-4"></i>
                            <span>Simpan Hasil Produksi</span>
                        </button>
                    </form>
                </div>
            </section>

            {{-- TABEL RIWAYAT SESI --}}
            <section class="rounded-3xl border border-slate-200/70 bg-white shadow-sm lg:col-span-3">
                <div class="p-4 sm:p-6">
                    <div class="mb-5 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-brand-300">
                                <i data-lucide="history" class="h-5 w-5"></i>
                            </div>
                            <h3 class="text-base font-bold text-slate-900">Hasil Sesi Ini</h3>
                        </div>
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-[11px] font-medium text-slate-600"
                              x-text="(sesiAktif?.produksi_per_jam?.length || 0) + ' catatan'"></span>
                    </div>

                    <div class="-mx-4 overflow-x-auto border-t border-slate-100 sm:mx-0">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Jam</th>
                                    <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Output</th>
                                    <th class="whitespace-nowrap px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500">Reject</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="prod in (sesiAktif?.produksi_per_jam || [])" :key="prod.id_produksi">
                                    <tr class="border-t border-slate-100 transition hover:bg-slate-50/60">
                                        <td class="px-4 py-3.5 align-middle">
                                            <div class="flex items-center gap-1.5 text-xs text-slate-600">
                                                <i data-lucide="clock" class="h-3.5 w-3.5 shrink-0 text-slate-400"></i>
                                                <span class="whitespace-nowrap" x-text="formatJam(prod.jam_mulai) + ' - ' + formatJam(prod.jam_selesai)"></span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3.5 align-middle">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-green-50 px-2.5 py-1 text-[10px] font-semibold text-green-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                                <span x-text="prod.jumlah_output"></span>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3.5 align-middle">
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-[10px] font-semibold text-red-700">
                                                <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                                <span x-text="prod.jumlah_reject"></span>
                                            </span>
                                        </td>
                                    </tr>
                                </template>

                                <template x-if="!sesiAktif?.produksi_per_jam || sesiAktif.produksi_per_jam.length === 0">
                                    <tr>
                                        <td colspan="3" class="py-12 text-center">
                                            <div class="flex flex-col items-center gap-2 text-slate-400">
                                                <span class="flex h-14 w-14 items-center justify-center rounded-3xl bg-slate-50">
                                                    <i data-lucide="inbox" class="h-7 w-7"></i>
                                                </span>
                                                <p class="text-sm">Belum ada data produksi.</p>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    @include('partials.motion')
    <script>
        function operatorDashboard(initialData) {
            return {
                sedangBekerja: initialData.sedangBekerja,
                sesiAktif: initialData.sesiAktif,
                formCheckIn: { 
                    id_mesin: '', 
                    id_shift: initialData.idShiftOtomatis // <--- Langsung terisi otomatis
                },
                formProduksi: { jam_mulai: '', jam_selesai: '', jumlah_output: 0, jumlah_reject: 0, keterangan: '' },

                init() {
                    this.formProduksi.jam_selesai = this.nowLocal();
                    
                    // render ulang ikon lucide saat state berubah
                    this.$watch('sedangBekerja', () => this.$nextTick(() => window.lucide && lucide.createIcons()));
                    this.$watch('sesiAktif', () => this.$nextTick(() => window.lucide && lucide.createIcons()));
                },

                // --- Statistik sesi ---
                get totalOutput() {
                    return (this.sesiAktif?.produksi_per_jam || []).reduce((a, p) => a + Number(p.jumlah_output || 0), 0);
                },
                get totalReject() {
                    return (this.sesiAktif?.produksi_per_jam || []).reduce((a, p) => a + Number(p.jumlah_reject || 0), 0);
                },
                get yieldPersen() {
                    const total = this.totalOutput + this.totalReject;
                    return total ? ((this.totalOutput / total) * 100).toFixed(1) : '0';
                },

                // --- Helper ---
                nowLocal() {
                    const d = new Date();
                    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
                    return d.toISOString().slice(0, 16);
                },
                csrf() { return document.querySelector('meta[name="csrf-token"]').content; },

                // --- API ---
                async checkIn() {
                    if(!this.formCheckIn.id_shift) {
                        alert("Shift belum terdeteksi sistem. Hubungi Admin.");
                        return;
                    }

                    try {
                        const res = await fetch('/penggunaan-mesin/check-in', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() },
                            body: JSON.stringify(this.formCheckIn)
                        });
                        const data = await res.json();
                        if (res.ok) {
                            this.sesiAktif = data.data;
                            this.sedangBekerja = true;
                            alert(data.message);
                        } else {
                            alert(data.message || 'Terjadi kesalahan saat check-in.');
                        }
                    } catch (e) { console.error(e); }
                },

                async checkOut() {
                    if (!confirm('Yakin ingin menyelesaikan sesi ini?')) return;
                    try {
                        const res = await fetch(`/penggunaan-mesin/${this.sesiAktif.id_penggunaan}/check-out`, {
                            method: 'POST',
                            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrf() }
                        });
                        if (res.ok) {
                            this.sedangBekerja = false;
                            this.sesiAktif = null;
                            alert('Sesi berhasil diakhiri.');
                        }
                    } catch (e) { console.error(e); }
                },

                submitProduksi() {
                    // Form dinamis karena Controller me-return back()
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = '/produksi-per-jam';

                    const csrf = document.createElement('input');
                    csrf.type = 'hidden'; csrf.name = '_token'; csrf.value = this.csrf();
                    form.appendChild(csrf);

                    for (const key in this.formProduksi) {
                        const input = document.createElement('input');
                        input.type = 'hidden'; input.name = key; input.value = this.formProduksi[key];
                        form.appendChild(input);
                    }
                    document.body.appendChild(form);
                    form.submit();
                },

                formatWaktu(datetime) {
                    return datetime ? new Date(datetime).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' }) : '-';
                },
                formatJam(datetime) {
                    return datetime ? new Date(datetime).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : '-';
                }
            }
        }
    </script>
@endpush