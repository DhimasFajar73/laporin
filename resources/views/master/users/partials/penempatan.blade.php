@php
    $type = $penempatanType ?? null;

    $config = match ($type) {
        'leader' => [
            'label' => 'Leader Area',
            'icon' => 'shield-check',
            'warna' => 'indigo',
            'with_shift' => true,
            'with_tipe_prioritas' => true,
        ],
        'teknisi' => [
            'label' => 'Teknisi',
            'icon' => 'wrench',
            'warna' => 'amber',
            'with_shift' => true,
            'with_tipe_prioritas' => true,
        ],
        'ms' => [
            'label' => 'Maintenance Support',
            'icon' => 'settings',
            'warna' => 'emerald',
            'with_shift' => false,
            'with_tipe_prioritas' => false,
        ],
        'operator' => [
            'label' => 'Operator',
            'icon' => 'user-cog',
            'warna' => 'sky',
            'with_shift' => true,
            'with_tipe_prioritas' => false,
        ],
        default => null,
    };

    $isAktif = $user->status_aktif ?? true;
@endphp


@if($config)

{{-- ============================================ --}}
{{-- NOTICE: USER NONAKTIF                         --}}
{{-- ============================================ --}}
@if(!$isAktif)
    <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3.5 mb-4">
        <div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-amber-100 flex items-center justify-center shrink-0">
                <i data-lucide="alert-triangle" class="w-4 h-4 text-amber-600"></i>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-semibold text-amber-900">User sedang nonaktif</p>
                <p class="text-xs text-amber-700 mt-0.5">
                    Penempatan tetap ditampilkan sebagai arsip.
                    Aktifkan user terlebih dahulu untuk menambah atau mengubah penempatan.
                </p>
            </div>
        </div>
    </div>
@endif


{{-- ============================================ --}}
{{-- CARD: PENEMPATAN LINE & SHIFT                 --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">

    {{-- Header --}}
    <div class="px-4 sm:px-6 py-4 border-b border-slate-100">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-{{ $config['warna'] }}-100 flex items-center justify-center shrink-0">
                    <i data-lucide="{{ $config['icon'] }}" class="w-4 h-4 text-{{ $config['warna'] }}-600"></i>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900">Penempatan Line & Shift</h3>
                    <p class="text-xs text-slate-500">
                        Atur penempatan user <strong>{{ $config['label'] }}</strong> ke line produksi.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if(!$isAktif)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold
                                 bg-red-50 text-red-700">
                        <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                        Nonaktif
                    </span>
                @endif

                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold
                             bg-{{ $config['warna'] }}-50 text-{{ $config['warna'] }}-700">
                    <i data-lucide="{{ $config['icon'] }}" class="w-3.5 h-3.5"></i>
                    {{ $config['label'] }}
                </span>
            </div>
        </div>
    </div>

    <div class="p-4 sm:p-6 space-y-5">

        {{-- TABEL PENEMPATAN YANG SUDAH ADA --}}
        <div>
            <div class="flex items-center justify-between mb-3">
                <h4 class="text-sm font-semibold text-slate-700">Penempatan Aktif</h4>
                <span class="text-xs text-slate-400">
                    {{ count($penempatan) }} penempatan
                </span>
            </div>

            @if(count($penempatan) === 0)
                <div class="rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 px-6 py-8 text-center">
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-slate-100 mb-3">
                        <i data-lucide="map-pin-off" class="w-6 h-6 text-slate-400"></i>
                    </div>
                    <p class="text-sm font-medium text-slate-600">Belum ada penempatan</p>
                    <p class="text-xs text-slate-400 mt-1">
                        Tambahkan penempatan line untuk user ini melalui form di bawah.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Line Produksi</th>
                                @if($config['with_shift'])
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Shift</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Tipe</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Prioritas</th>
                                @endif
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Bergabung</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wider">Berakhir</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($penempatan as $p)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-7 h-7 rounded-lg bg-{{ $config['warna'] }}-100 flex items-center justify-center shrink-0">
                                                <i data-lucide="factory" class="w-3.5 h-3.5 text-{{ $config['warna'] }}-600"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="font-semibold text-slate-900 truncate">
                                                    {{ $p['line']['nama_line_produksi'] ?? '-' }}
                                                </div>
                                                <div class="text-xs text-slate-400 truncate">
                                                    {{ $p['line']['gedung']['nama_gedung'] ?? '-' }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    @if($config['with_shift'])
                                        <td class="px-4 py-3">
                                            @if(!empty($p['shift']))
                                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium"
                                                      style="background-color: {{ $p['shift']['warna'] ?? '#e2e8f0' }}20;
                                                             color: {{ $p['shift']['warna'] ?? '#475569' }};">
                                                    <span class="w-1.5 h-1.5 rounded-full"
                                                          style="background-color: {{ $p['shift']['warna'] ?? '#475569' }};"></span>
                                                    {{ $p['shift']['nama_shift'] }}
                                                </span>
                                            @else
                                                <span class="text-slate-400">-</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            @if(($p['tipe'] ?? '') === 'primary')
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold
                                                             bg-emerald-50 text-emerald-700">
                                                    <i data-lucide="star" class="w-3 h-3"></i>
                                                    Primary
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold
                                                             bg-amber-50 text-amber-700">
                                                    <i data-lucide="star-off" class="w-3 h-3"></i>
                                                    Backup
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3">
                                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg
                                                         bg-slate-100 text-slate-700 text-xs font-bold">
                                                {{ $p['prioritas'] ?? 1 }}
                                            </span>
                                        </td>
                                    @endif

                                    <td class="px-4 py-3 text-slate-600 text-xs">
                                        {{ !empty($p['tanggal_bergabung']) ? \Carbon\Carbon::parse($p['tanggal_bergabung'])->format('d M Y') : '-' }}
                                    </td>

                                    <td class="px-4 py-3 text-slate-600 text-xs">
                                        {{ !empty($p['tanggal_berakhir']) ? \Carbon\Carbon::parse($p['tanggal_berakhir'])->format('d M Y') : '-' }}
                                    </td>

                                    <td class="px-4 py-3 text-right">
                                        <form method="POST"
                                              action="{{ route('master.users.penempatan.destroy', [$user, $p['id']]) }}"
                                              onsubmit="return confirm('Yakin ingin menghapus penempatan ini?');"
                                              class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="inline-flex items-center justify-center w-7 h-7 rounded-lg
                                                           text-red-500 hover:bg-red-50 transition"
                                                    title="Hapus">
                                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- ============================================ --}}
        {{-- FORM TAMBAH PENEMPATAN (HANYA JIKA AKTIF)     --}}
        {{-- ============================================ --}}
        @if($isAktif)
        <div class="rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden">

            <div class="px-4 py-3 border-b border-slate-200 flex items-center gap-2">
                <div class="w-7 h-7 rounded-lg bg-slate-900 flex items-center justify-center shrink-0">
                    <i data-lucide="plus" class="w-4 h-4 text-white"></i>
                </div>
                <div>
                    <h4 class="text-sm font-semibold text-slate-900">Tambah Penempatan</h4>
                    <p class="text-xs text-slate-500">Assign user ini ke line produksi.</p>
                </div>
            </div>

            <form method="POST"
                  action="{{ route('master.users.penempatan.store', $user) }}"
                  class="p-4">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div class="md:col-span-2">
                        <label for="id_line_produksi" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Line Produksi <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <i data-lucide="factory" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                            <select name="id_line_produksi" id="id_line_produksi" required
                                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                           focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                                <option value="">-- Pilih Line Produksi --</option>
                                @foreach($lines as $line)
                                    <option value="{{ $line->id_line_produksi }}">
                                        {{ $line->nama_line_produksi }}
                                        @if($line->gedung) — {{ $line->gedung->nama_gedung }} @endif
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                        </div>
                        @error('id_line_produksi')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    @if($config['with_shift'])
                        <div>
                            <label for="id_shift" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Shift <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i data-lucide="clock" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                                <select name="id_shift" id="id_shift" required
                                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                                    <option value="">-- Pilih Shift --</option>
                                    @foreach($shifts as $shift)
                                        <option value="{{ $shift->id_shift }}">{{ $shift->nama_shift }}</option>
                                    @endforeach
                                </select>
                                <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            </div>
                            @error('id_shift')
                                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tipe" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Tipe <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <i data-lucide="star" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none z-10"></i>
                                <select name="tipe" id="tipe" required
                                        class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                               focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition appearance-none">
                                    <option value="primary">Primary (Utama)</option>
                                    <option value="backup">Backup (Cadangan)</option>
                                </select>
                                <i data-lucide="chevron-down" class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            </div>
                            @error('tipe')
                                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="prioritas" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                                Prioritas
                            </label>
                            <div class="relative">
                                <i data-lucide="hash" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                                <input type="number" name="prioritas" id="prioritas" min="1" max="99" value="1"
                                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                              focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                            </div>
                            <p class="text-xs text-slate-400 mt-1.5">Angka kecil = prioritas lebih tinggi.</p>
                            @error('prioritas')
                                <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="tanggal_bergabung" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Tanggal Bergabung
                        </label>
                        <div class="relative">
                            <i data-lucide="calendar-plus" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            <input type="date" name="tanggal_bergabung" id="tanggal_bergabung"
                                   value="{{ now()->format('Y-m-d') }}"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                          focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                        </div>
                        @error('tanggal_bergabung')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tanggal_berakhir" class="block text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">
                            Tanggal Berakhir
                        </label>
                        <div class="relative">
                            <i data-lucide="calendar-x" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"></i>
                            <input type="date" name="tanggal_berakhir" id="tanggal_berakhir"
                                   class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm text-slate-900
                                          focus:outline-none focus:ring-2 focus:ring-slate-900 focus:border-transparent transition">
                        </div>
                        <p class="text-xs text-slate-400 mt-1.5">Kosongkan apabila masih aktif.</p>
                        @error('tanggal_berakhir')
                            <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                </div>

                @error('penempatan')
                    <div class="mt-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3">
                        <div class="flex items-start gap-2">
                            <i data-lucide="alert-circle" class="w-4 h-4 text-red-500 shrink-0 mt-0.5"></i>
                            <p class="text-xs text-red-700">{{ $message }}</p>
                        </div>
                    </div>
                @enderror

                <div class="mt-4 flex justify-end">
                    <button type="submit"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl
                                   bg-slate-900 text-white text-sm font-semibold hover:bg-slate-800 transition">
                        <i data-lucide="plus-circle" class="w-4 h-4"></i>
                        <span>Tambah Penempatan</span>
                    </button>
                </div>

            </form>
        </div>
        @else
        {{-- Info saat nonaktif --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-6 text-center">
            <div class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-slate-100 mb-2">
                <i data-lucide="lock" class="w-5 h-5 text-slate-400"></i>
            </div>
            <p class="text-sm font-medium text-slate-600">Form tambah penempatan dinonaktifkan</p>
            <p class="text-xs text-slate-400 mt-1">
                Aktifkan user terlebih dahulu untuk menambah atau mengubah penempatan.
            </p>
        </div>
        @endif

    </div>
</div>
@endif