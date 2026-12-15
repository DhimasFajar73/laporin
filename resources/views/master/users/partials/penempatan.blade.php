
@php
    $type = $penempatanType ?? null;

    $config = match ($type) {
        'leader' => [
            'label' => 'Leader Area',
            'icon' => 'shield-check',
            'tile' => 'bg-indigo-100',
            'iconText' => 'text-indigo-600',
            'badge' => 'bg-indigo-50 text-indigo-700',
        ],
        'teknisi' => [
            'label' => 'Teknisi',
            'icon' => 'wrench',
            'tile' => 'bg-amber-100',
            'iconText' => 'text-amber-600',
            'badge' => 'bg-amber-50 text-amber-700',
        ],
        'ms' => [
            'label' => 'Maintenance Support',
            'icon' => 'settings',
            'tile' => 'bg-emerald-100',
            'iconText' => 'text-emerald-600',
            'badge' => 'bg-emerald-50 text-emerald-700',
        ],
        'operator' => [
            'label' => 'Operator',
            'icon' => 'user-cog',
            'tile' => 'bg-sky-100',
            'iconText' => 'text-sky-600',
            'badge' => 'bg-sky-50 text-sky-700',
        ],
        'data_entry' => [
            'label' => 'Data Entry',
            'icon' => 'file-text',
            'tile' => 'bg-teal-100',
            'iconText' => 'text-teal-600',
            'badge' => 'bg-teal-50 text-teal-700',
        ],
        default => null,
    };

    $isAktif = $user->status_aktif ?? true;

    $tanggalBergabungDefault = $user->tanggal_join
        ? \Carbon\Carbon::parse($user->tanggal_join)->format('Y-m-d')
        : '';

    $tanggalBerakhirDefault = $user->tanggal_berakhir_join
        ? \Carbon\Carbon::parse($user->tanggal_berakhir_join)->format('Y-m-d')
        : '';

    $lb  = 'mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500';
    $in  = 'w-full rounded-2xl border border-slate-200 bg-white py-3 text-sm text-slate-900 transition focus:border-transparent focus:outline-none focus:ring-2 focus:ring-slate-900';
    $ico = 'pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400';
    $err = 'mt-1.5 text-xs text-red-600';
    $th  = 'px-4 py-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap';
@endphp

@if($config)

    {{-- NOTICE: USER NONAKTIF --}}
    @if(!$isAktif)
        <div data-reveal class="rounded-3xl border border-amber-200 bg-amber-50 px-4 py-4 sm:px-6 mt-6">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-amber-100">
                    <i data-lucide="alert-triangle" class="h-5 w-5 text-amber-600"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-amber-900">User sedang nonaktif</p>
                    <p class="mt-0.5 text-xs text-amber-700">
                        Penempatan tetap ditampilkan sebagai arsip.
                        Aktifkan user terlebih dahulu untuk menambah atau mengubah penempatan.
                    </p>
                </div>
            </div>
        </div>
    @endif

    {{-- CARD: PENEMPATAN LINE --}}
    <section data-reveal class="overflow-hidden rounded-3xl border border-slate-200/70 bg-white shadow-sm mt-6">

        {{-- HEADER --}}
        <div class="border-b border-slate-100 p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $config['tile'] }}">
                        <i data-lucide="{{ $config['icon'] }}" class="h-5 w-5 {{ $config['iconText'] }}"></i>
                    </div>
                    <div>
                        <h3 data-split class="text-lg font-bold text-slate-900 sm:text-xl">
                            Penempatan Line
                        </h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Atur penempatan user <strong>{{ $config['label'] }}</strong> ke line produksi.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    @if(!$isAktif)
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                            Nonaktif
                        </span>
                    @endif

                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-semibold {{ $config['badge'] }}">
                        <i data-lucide="{{ $config['icon'] }}" class="h-3.5 w-3.5"></i>
                        {{ $config['label'] }}
                    </span>
                </div>
            </div>
        </div>

        <div class="space-y-6 p-4 sm:p-6">

            {{-- TABEL RIWAYAT PENEMPATAN --}}
            <div>
                <div class="mb-3 flex items-center justify-between">
                    <h4 class="text-sm font-semibold text-slate-700">Riwayat Penempatan</h4>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">
                        {{ count($penempatan) }} penempatan
                    </span>
                </div>

                @if(count($penempatan) === 0)
                    <div class="rounded-3xl border-2 border-dashed border-slate-200 bg-slate-50 px-6 py-10 text-center">
                        <div class="mb-3 inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100">
                            <i data-lucide="map-pin-off" class="h-7 w-7 text-slate-400"></i>
                        </div>
                        <p class="text-sm font-medium text-slate-600">Belum ada penempatan</p>
                        <p class="mt-1 text-xs text-slate-400">
                            Tambahkan penempatan line untuk user ini melalui form di bawah.
                        </p>
                    </div>
                @else
                    <div class="overflow-x-auto rounded-2xl border border-slate-200">
                        <table class="table-standard w-full min-w-[600px] text-sm">
                            <thead class="border-b border-slate-200 bg-slate-50">
                                <tr>
                                    <th class="{{ $th }}">Line Produksi</th>
                                    <th class="{{ $th }}">Tanggal Bergabung Line</th>
                                    <th class="{{ $th }}">Tanggal Berakhir</th>
                                    <th class="{{ $th }} text-right">Aksi</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">
                                @foreach($penempatan as $p)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="px-4 py-3">
                                            <div class="flex items-center gap-2.5">
                                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $config['tile'] }}">
                                                    <i data-lucide="factory" class="h-4 w-4 {{ $config['iconText'] }}"></i>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="truncate font-semibold text-slate-900">
                                                        {{ $p['line']['nama_line_produksi'] ?? '-' }}
                                                    </div>
                                                    <div class="truncate text-xs text-slate-400">
                                                        {{ $p['line']['gedung']['nama_gedung'] ?? '-' }}
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                            {{ !empty($p['tanggal_bergabung']) ? \Carbon\Carbon::parse($p['tanggal_bergabung'])->format('d M Y') : '-' }}
                                        </td>

                                        <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                            @if(!empty($p['tanggal_berakhir']))
                                                {{ \Carbon\Carbon::parse($p['tanggal_berakhir'])
                                                    ->timezone(config('app.timezone'))
                                                    ->format('d M Y') }}
                                            @else
                                                -
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 text-right">
                                            <form method="POST"
                                                  action="{{ route('master.users.penempatan.destroy', [$user, $p['id']]) }}"
                                                  onsubmit="return confirm('Yakin ingin menutup penempatan ini?');"
                                                  class="inline-block">
                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="inline-flex h-8 w-8 items-center justify-center rounded-xl text-red-500 transition hover:bg-red-50"
                                                        title="Tutup penempatan">
                                                    <i data-lucide="x-circle" class="h-4 w-4"></i>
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

            {{-- FORM TAMBAH PENEMPATAN --}}
            @if($isAktif)
                <div class="overflow-hidden rounded-3xl border border-slate-200 bg-slate-50/50">

                    <div class="flex items-center gap-3 border-b border-slate-200 px-4 py-4 sm:px-5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-slate-900">
                            <i data-lucide="plus" class="h-4 w-4 text-white"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-slate-900">Tambah Penempatan</h4>
                            <p class="text-xs text-slate-500">Assign user ini ke line produksi.</p>
                        </div>
                    </div>

                    <form method="POST"
                          action="{{ route('master.users.penempatan.store', $user) }}"
                          class="p-4 sm:p-5">
                        @csrf

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                            {{-- LINE PRODUKSI --}}
                            <div class="md:col-span-2">
                                <label for="id_line_produksi" class="{{ $lb }}">
                                    Line Produksi <span class="text-red-500">*</span>
                                </label>

                                <div class="relative">
                                    <i data-lucide="factory" class="{{ $ico }} z-10"></i>

                                    <select name="id_line_produksi" id="id_line_produksi" required
                                            class="{{ $in }} appearance-none pl-11 pr-11">
                                        <option value="">-- Pilih Line Produksi --</option>

                                        @foreach($lines as $line)
                                            <option value="{{ $line->id_line_produksi }}"
                                                {{ old('id_line_produksi') == $line->id_line_produksi ? 'selected' : '' }}>
                                                {{ $line->nama_line_produksi }}
                                                @if($line->gedung)
                                                    — {{ $line->gedung->nama_gedung }}
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>

                                    <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
                                </div>

                                @error('id_line_produksi')
                                    <p class="{{ $err }}">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- TANGGAL BERGABUNG LINE --}}
                            <div>
                                <label for="tanggal_bergabung" class="{{ $lb }}">
                                    Tanggal Bergabung Line
                                </label>

                                <div class="relative">
                                    <i data-lucide="calendar-plus" class="{{ $ico }}"></i>

                                    <input type="date"
                                           name="tanggal_bergabung"
                                           id="tanggal_bergabung"
                                           value="{{ old('tanggal_bergabung', $tanggalBergabungDefault) }}"
                                           class="{{ $in }} pl-11 pr-4">
                                </div>

                                <p class="mt-1.5 text-xs text-slate-400">
                                    Tanggal mulai user ditempatkan pada line ini.
                                </p>

                                @error('tanggal_bergabung')
                                    <p class="{{ $err }}">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- TANGGAL BERAKHIR --}}
                            <div>
                                <label for="tanggal_berakhir" class="{{ $lb }}">
                                    Tanggal Berakhir
                                </label>

                                <div class="relative">
                                    <i data-lucide="calendar-x" class="{{ $ico }}"></i>

                                    <input type="date"
                                           name="tanggal_berakhir"
                                           id="tanggal_berakhir"
                                           value="{{ old('tanggal_berakhir', $tanggalBerakhirDefault) }}"
                                           class="{{ $in }} pl-11 pr-4">
                                </div>

                                <p class="mt-1.5 text-xs text-slate-400">
                                    Kosong jika user belum memiliki tanggal keluar.
                                </p>

                                @error('tanggal_berakhir')
                                    <p class="{{ $err }}">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>

                        {{-- ERROR PENEMPATAN --}}
                        @error('penempatan')
                            <div class="mt-4 rounded-2xl border border-red-200 bg-red-50 px-4 py-3">
                                <div class="flex items-start gap-2">
                                    <i data-lucide="alert-circle" class="mt-0.5 h-4 w-4 shrink-0 text-red-500"></i>
                                    <p class="text-xs text-red-700">{{ $message }}</p>
                                </div>
                            </div>
                        @enderror

                        {{-- BUTTON --}}
                        <div class="mt-5 flex justify-end">
                            <button type="submit"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-slate-900 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800 sm:w-auto">
                                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                                <span>Tambah Penempatan</span>
                            </button>
                        </div>

                    </form>
                </div>

            @else

                {{-- INFO SAAT NONAKTIF --}}
                <div class="rounded-3xl border border-slate-200 bg-slate-50 px-4 py-8 text-center">
                    <div class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100">
                        <i data-lucide="lock" class="h-6 w-6 text-slate-400"></i>
                    </div>
                    <p class="text-sm font-medium text-slate-600">
                        Form tambah penempatan dinonaktifkan
                    </p>
                    <p class="mt-1 text-xs text-slate-400">
                        Aktifkan user terlebih dahulu untuk menambah atau mengubah penempatan.
                    </p>
                </div>

            @endif

        </div>
    </section>

    {{-- SINKRONISASI TANGGAL ADMINISTRASI KE FORM PENEMPATAN --}}
    @if($isAktif)
        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const tanggalMasukInput = document.querySelector(
                    '[name="tanggal_join"]'
                );

                const tanggalKeluarInput = document.querySelector(
                    '[name="tanggal_berakhir_join"]'
                );

                const tanggalBergabungInput = document.getElementById(
                    'tanggal_bergabung'
                );

                const tanggalBerakhirInput = document.getElementById(
                    'tanggal_berakhir'
                );

                function sinkronkanTanggalMasuk() {
                    if (tanggalMasukInput && tanggalBergabungInput) {
                        tanggalBergabungInput.value = tanggalMasukInput.value;
                    }
                }

                function sinkronkanTanggalKeluar() {
                    if (tanggalKeluarInput && tanggalBerakhirInput) {
                        tanggalBerakhirInput.value = tanggalKeluarInput.value;
                    }
                }

                sinkronkanTanggalMasuk();
                sinkronkanTanggalKeluar();

                if (tanggalMasukInput) {
                    tanggalMasukInput.addEventListener('input', sinkronkanTanggalMasuk);
                    tanggalMasukInput.addEventListener('change', sinkronkanTanggalMasuk);
                }

                if (tanggalKeluarInput) {
                    tanggalKeluarInput.addEventListener('input', sinkronkanTanggalKeluar);
                    tanggalKeluarInput.addEventListener('change', sinkronkanTanggalKeluar);
                }

            });
        </script>
    @endif

@endif
