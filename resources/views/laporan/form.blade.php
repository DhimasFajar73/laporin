@php
    $qrMesin = $mesinTerpilih ?? null;

    $selectedLine = (string) old('id_line_produksi', $laporan?->id_line_produksi ?? $qrMesin?->id_line_produksi ?? '');
    $selectedLineModel = $selectedLine !== ''
        ? $lines->firstWhere('id_line_produksi', (int) $selectedLine)
        : null;
    $selectedGedung = (string) old('id_gedung_filter', $selectedLineModel?->id_gedung ?? '');
    $selectedMesin = (string) old('id_mesin', $laporan?->id_mesin ?? $qrMesin?->id_mesin ?? '');
    $selectedUrgensi = old('tingkat_urgensi', $laporan?->tingkat_urgensi ?? 'sedang');
    $activeMachineIds = array_map('intval', $activeMachineIds ?? []);
    $existingLampiran = $laporan ? $laporan->lampiran : collect();
    $removedLampiran = array_map('intval', old('lampiran_hapus', []));
@endphp

{{-- ============================================ --}}
{{-- SECTION: LOKASI & MESIN                       --}}
{{-- ============================================ --}}
<div class="mb-8">
    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-slate-900">
            <i data-lucide="map-pin" class="h-5 w-5 text-brand-300"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Lokasi & Mesin</h3>
            <p class="text-sm text-slate-500">Pilih gedung, line produksi, lalu cari mesin berdasarkan kode atau nama.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- GEDUNG (FILTER) --}}
        <div>
            <label for="id_gedung_filter" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                Gedung
            </label>
            <div class="relative">
                <i data-lucide="building-2" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                <select id="id_gedung_filter"
                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    <option value="">Semua Gedung</option>
                    @foreach ($gedungs ?? [] as $gedung)
                        <option value="{{ $gedung->id_gedung }}" @selected($selectedGedung === (string) $gedung->id_gedung)>
                            {{ $gedung->nama_gedung }}
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            </div>
        </div>

        {{-- LINE PRODUKSI --}}
        <div>
            <label for="id_line_produksi" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                Line Produksi <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <i data-lucide="git-branch" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                <select name="id_line_produksi" id="id_line_produksi" required
                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
                    <option value="">-- Pilih Line Produksi --</option>
                    @foreach ($lines as $line)
                        <option value="{{ $line->id_line_produksi }}"
                                data-gedung-id="{{ $line->id_gedung }}"
                                @selected($selectedLine === (string) $line->id_line_produksi)>
                            {{ $line->gedung?->nama_gedung }} - {{ $line->nama_line_produksi }}
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            </div>
            @error('id_line_produksi')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        {{-- PENCARIAN MESIN --}}
        <div>
            <label for="id_mesin_search" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                Cari Mesin
            </label>
            <div class="relative">
                <i data-lucide="search" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                <input type="search" id="id_mesin_search" autocomplete="off"
                       placeholder="Ketik kode atau nama mesin..."
                       class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-medium text-slate-900 transition placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
            </div>
        </div>

        {{-- MESIN --}}
        <div>
            <label for="id_mesin" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
                Mesin <span class="text-red-500">*</span>
            </label>
            <div class="relative">
                <i data-lucide="cpu" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 z-10"></i>
                <select name="id_mesin" id="id_mesin" required
                        class="w-full appearance-none rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-10 text-sm font-semibold text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 disabled:bg-slate-50 disabled:cursor-not-allowed disabled:text-slate-400">
                    <option value="">-- Pilih Mesin --</option>
                    @foreach ($mesin as $m)
                        @php
                            $hasActiveReport = in_array((int) $m->id_mesin, $activeMachineIds, true);
                        @endphp
                        <option value="{{ $m->id_mesin }}"
                                data-line-id="{{ $m->id_line_produksi }}"
                                data-gedung-id="{{ $m->line?->id_gedung }}"
                                data-search="{{ strtolower($m->kode_mesin . ' ' . $m->nama_mesin . ' ' . ($m->line?->kode_line ?? '') . ' ' . ($m->line?->nama_line_produksi ?? '')) }}"
                                @if($hasActiveReport) disabled @endif
                                @selected($selectedMesin === (string) $m->id_mesin)>
                            {{ $m->kode_mesin }} - {{ $m->nama_mesin }}
                            @if ($m->line) ({{ $m->line->kode_line }}) @endif
                            @if($hasActiveReport) - [Masih ada laporan aktif] @endif
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            </div>
            <div id="mesin-info-wrap" class="mt-2 flex items-start gap-1.5 text-xs text-slate-400">
                <i data-lucide="info" class="h-3.5 w-3.5 shrink-0 mt-0.5"></i>
                <span id="mesin-info">Pilih line produksi terlebih dahulu.</span>
            </div>
            @error('id_mesin')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- SECTION: TINGKAT URGENSI                      --}}
{{-- ============================================ --}}
<div class="mb-8">
    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-100">
            <i data-lucide="alert-triangle" class="h-5 w-5 text-red-600"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Tingkat Urgensi</h3>
            <p class="text-sm text-slate-500">Pilih seberapa mendesak laporan ini ditangani.</p>
        </div>
    </div>

    @php
        $urgensiWarna = [
            'rendah' => ['bg' => 'bg-green-50',  'border' => 'border-green-200',  'text' => 'text-green-700',  'dot' => 'bg-green-500'],
            'sedang' => ['bg' => 'bg-amber-50',  'border' => 'border-amber-200',  'text' => 'text-amber-700',  'dot' => 'bg-amber-500'],
            'tinggi' => ['bg' => 'bg-orange-50', 'border' => 'border-orange-200', 'text' => 'text-orange-700', 'dot' => 'bg-orange-500'],
            'kritis' => ['bg' => 'bg-red-50',    'border' => 'border-red-200',    'text' => 'text-red-700',    'dot' => 'bg-red-500'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach (config('laporin.urgencies', []) as $key => $label)
            @php
                $warna = $urgensiWarna[$key] ?? ['bg' => 'bg-slate-100', 'border' => 'border-slate-200', 'text' => 'text-slate-700', 'dot' => 'bg-slate-400'];
                $isChecked = (string) $selectedUrgensi === (string) $key;
            @endphp

            <label class="urgensi-item group relative flex items-center gap-3 p-4 rounded-xl border-2 cursor-pointer transition
                          {{ $isChecked ? $warna['border'].' '.$warna['bg'] : 'border-slate-200 bg-white hover:border-slate-300' }}"
                   data-urgensi="{{ $key }}">
                <input type="radio" name="tingkat_urgensi" value="{{ $key }}" @checked($isChecked)
                       class="urgensi-radio h-4 w-4 text-slate-900 focus:ring-slate-900 focus:ring-offset-0 cursor-pointer shrink-0">
                <span class="flex items-center gap-2 flex-1 min-w-0">
                    <span class="h-2 w-2 rounded-full {{ $warna['dot'] }} shrink-0"></span>
                    <span class="font-semibold text-slate-900 text-sm truncate">{{ $label }}</span>
                </span>
                <span class="absolute top-4 right-4 flex h-4 w-4 items-center justify-center rounded-full bg-slate-900 opacity-0 scale-50 transition-all duration-200 group-has-[:checked]:opacity-100 group-has-[:checked]:scale-100">
                    <i data-lucide="check" class="h-2.5 w-2.5 text-white"></i>
                </span>
            </label>
        @endforeach
    </div>
    @error('tingkat_urgensi')
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- ============================================ --}}
{{-- SECTION: PRODUK & DESKRIPSI KERUSAKAN         --}}
{{-- ============================================ --}}
<div class="mb-8">
    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100">
            <i data-lucide="file-text" class="h-5 w-5 text-blue-600"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Produk & Deskripsi Kerusakan</h3>
            <p class="text-sm text-slate-500">Sebutkan produk yang sedang diproduksi dan jelaskan kondisi kerusakan mesin.</p>
        </div>
    </div>

    <div class="mb-6">
        <label for="produk" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Produk yang Sedang Diproduksi <span class="text-slate-400 font-medium normal-case tracking-normal">(Opsional)</span>
        </label>
        <div class="relative">
            <i data-lucide="package" class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            <input type="text" name="produk" id="produk" maxlength="150"
                   value="{{ old('produk', $laporan?->produk ?? '') }}"
                   placeholder="Contoh: Botol PET 600ml, Kemasan Sachet 20g, dll."
                   class="w-full rounded-xl border border-slate-200 bg-white py-3 pl-11 pr-4 text-sm font-medium text-slate-900 transition placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">
        </div>
        <p class="mt-2 text-xs text-slate-400">
            <i data-lucide="info" class="inline h-3 w-3 -mt-0.5"></i>
            Tidak wajib diisi, maksimal 150 karakter.
        </p>
        @error('produk')
            <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="relative">
        <label for="deskripsi_kerusakan" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Deskripsi Kerusakan <span class="text-red-500">*</span>
        </label>
        <textarea name="deskripsi_kerusakan" id="deskripsi_kerusakan" rows="6" required minlength="10" maxlength="2000"
                  placeholder="Contoh: Mesin mengeluarkan suara tidak normal saat dioperasikan, ada asap dari bagian motor, dan getaran berlebih pada area poros utama..."
                  class="w-full resize-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm leading-relaxed text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('deskripsi_kerusakan', $laporan?->deskripsi_kerusakan ?? '') }}</textarea>
        <div class="mt-2 flex items-center justify-between">
            <p class="text-xs text-slate-400">
                <i data-lucide="info" class="inline h-3 w-3 -mt-0.5"></i>
                Minimal 10 karakter. Semakin detail, semakin cepat ditangani.
            </p>
            <p class="text-xs text-slate-400"><span id="char-counter">0</span> / 2000</p>
        </div>
    </div>
    @error('deskripsi_kerusakan')
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- ============================================ --}}
{{-- SECTION: LAMPIRAN PENDUKUNG                   --}}
{{-- ============================================ --}}
<div>
    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100">
            <i data-lucide="paperclip" class="h-5 w-5 text-emerald-600"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Lampiran Pendukung</h3>
            <p class="text-sm text-slate-500">Opsional. Unggah foto atau dokumen kerusakan (maksimal 10 file).</p>
        </div>
    </div>

    @if ($existingLampiran->isNotEmpty())
        <div class="mb-4">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Lampiran Tersimpan</p>
            <div class="space-y-2">
                @foreach ($existingLampiran as $lampiran)
                    <label class="flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                        <input type="checkbox" name="lampiran_hapus[]" value="{{ $lampiran->id_lampiran }}"
                               @checked(in_array((int) $lampiran->id_lampiran, $removedLampiran, true))
                               class="lampiran-hapus h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                        <span class="flex min-w-0 flex-1 items-center gap-2">
                            <i data-lucide="file-text" class="h-4 w-4 shrink-0 text-slate-400"></i>
                            <span class="truncate">{{ basename($lampiran->file_path) }}</span>
                        </span>
                        <a href="{{ route('laporan.lampiran', [$laporan, $lampiran]) }}" target="_blank"
                           class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 hover:underline">
                            <i data-lucide="eye" class="h-3.5 w-3.5"></i> Lihat
                        </a>
                        <span class="text-[11px] text-slate-400">Centang untuk menghapus</span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-4">
        <label for="lampiran" class="mb-2 block text-xs font-semibold uppercase tracking-wider text-slate-500">
            Tambah Lampiran
        </label>
        <input type="file" name="lampiran[]" id="lampiran" multiple
               accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
               class="block w-full cursor-pointer rounded-xl border border-slate-200 bg-white text-sm text-slate-600 file:mr-4 file:cursor-pointer file:rounded-l-xl file:border-0 file:bg-slate-900 file:px-4 file:py-3 file:text-sm file:font-semibold file:text-white hover:file:bg-slate-800">
        <p class="mt-2 text-xs text-slate-400">
            <i data-lucide="info" class="inline h-3 w-3 -mt-0.5"></i>
            Maksimal 10 file, masing-masing maksimal 5 MB. Format: JPG, JPEG, PNG, WEBP, atau PDF.
        </p>
        <p id="lampiran-error" class="mt-2 hidden text-xs font-medium text-red-600"></p>
        @error('lampiran')
            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
        @error('lampiran_hapus')
            <p class="mt-2 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
        @foreach ($errors->get('lampiran.*') as $messages)
            <p class="mt-2 text-xs font-medium text-red-600">{{ $messages[0] ?? 'Lampiran tidak valid.' }}</p>
        @endforeach
    </div>
</div>

{{-- ============================================ --}}
{{-- SCRIPT: Filter Mesin & Counter Karakter       --}}
{{-- ============================================ --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const gedungSelect = document.getElementById('id_gedung_filter');
    const lineSelect   = document.getElementById('id_line_produksi');
    const mesinSelect  = document.getElementById('id_mesin');
    const searchInput  = document.getElementById('id_mesin_search');
    const mesinInfo    = document.getElementById('mesin-info');

    if (lineSelect && mesinSelect) {
        const allLineOptions  = Array.from(lineSelect.options).map(function (option) { return option.cloneNode(true); });
        const allMesinOptions = Array.from(mesinSelect.options).map(function (option) { return option.cloneNode(true); });

        function updateMesinInfo(jumlah, totalAktif) {
            if (!mesinInfo) return;
            if (!lineSelect.value) {
                mesinInfo.textContent = 'Pilih line produksi terlebih dahulu.';
            } else if (jumlah === 0) {
                mesinInfo.textContent = 'Tidak ada mesin yang cocok pada line ini.';
            } else if (totalAktif > 0) {
                mesinInfo.textContent = jumlah + ' mesin tersedia pada line ini. ' + totalAktif + ' mesin tidak dapat dipilih karena masih memiliki laporan aktif.';
            } else {
                mesinInfo.textContent = jumlah + ' mesin tersedia pada line ini.';
            }
        }

        function filterLines() {
            const selectedGedung = gedungSelect ? gedungSelect.value : '';
            const currentLine = lineSelect.value;

            lineSelect.innerHTML = '';
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = '-- Pilih Line Produksi --';
            lineSelect.appendChild(defaultOption);

            let lineMasihAda = false;

            allLineOptions.forEach(function (option) {
                if (!option.value) return;
                if (!selectedGedung || String(option.dataset.gedungId) === String(selectedGedung)) {
                    lineSelect.appendChild(option.cloneNode(true));
                    if (String(option.value) === String(currentLine)) lineMasihAda = true;
                }
            });

            if (lineMasihAda) {
                const matching = Array.from(lineSelect.options).find(function (option) {
                    return String(option.value) === String(currentLine);
                });
                if (matching) matching.selected = true;
            } else {
                lineSelect.value = '';
            }
        }

        function filterMesin() {
            const selectedLine = lineSelect.value;
            const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';
            const currentMesin = mesinSelect.value;

            mesinSelect.innerHTML = '';
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = '-- Pilih Mesin --';
            mesinSelect.appendChild(defaultOption);

            let jumlahMesin = 0;
            let mesinAktif = 0;
            let mesinTerpilihMasihAda = false;

            allMesinOptions.forEach(function (option) {
                if (!option.value) return;
                if (String(option.dataset.lineId) !== String(selectedLine)) return;

                const textSearch = option.dataset.search || option.textContent.toLowerCase();
                if (keyword && !textSearch.includes(keyword)) return;

                const clonedOption = option.cloneNode(true);
                const isDisabled = option.hasAttribute('disabled');
                if (isDisabled) {
                    clonedOption.setAttribute('disabled', 'disabled');
                    mesinAktif++;
                }
                mesinSelect.appendChild(clonedOption);
                jumlahMesin++;

                if (String(option.value) === String(currentMesin) && !isDisabled) {
                    mesinTerpilihMasihAda = true;
                }
            });

            mesinSelect.disabled = !selectedLine;

            if (selectedLine && mesinTerpilihMasihAda) {
                mesinSelect.value = currentMesin;
            } else if (selectedLine) {
                mesinSelect.value = '';
            }

            updateMesinInfo(jumlahMesin, mesinAktif);
        }

        if (gedungSelect) {
            gedungSelect.addEventListener('change', function () {
                filterLines();
                filterMesin();
            });
        }

        lineSelect.addEventListener('change', function () {
            if (gedungSelect && lineSelect.value) {
                const selectedOption = lineSelect.options[lineSelect.selectedIndex];
                const gedungId = selectedOption ? selectedOption.dataset.gedungId : '';
                if (gedungId && gedungSelect.value !== String(gedungId)) {
                    gedungSelect.value = String(gedungId);
                }
            }
            filterMesin();
        });

        if (searchInput) {
            searchInput.addEventListener('input', filterMesin);
        }

        filterLines();
        filterMesin();
    }

    const textarea = document.getElementById('deskripsi_kerusakan');
    const counter  = document.getElementById('char-counter');
    if (textarea && counter) {
        function updateCounter() { counter.textContent = textarea.value.length; }
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    }

    const urgenziItems = document.querySelectorAll('.urgensi-item');
    function updateUrgensiVisual() {
        urgenziItems.forEach(function (item) {
            const radio = item.querySelector('.urgensi-radio');
            if (!radio) return;
            const key = item.dataset.urgensi;

            item.classList.remove(
                'border-green-200', 'bg-green-50', 'border-amber-200', 'bg-amber-50',
                'border-orange-200', 'bg-orange-50', 'border-red-200', 'bg-red-50',
                'border-slate-200', 'bg-white'
            );

            if (radio.checked) {
                if (key === 'rendah') item.classList.add('border-green-200', 'bg-green-50');
                else if (key === 'sedang') item.classList.add('border-amber-200', 'bg-amber-50');
                else if (key === 'tinggi') item.classList.add('border-orange-200', 'bg-orange-50');
                else if (key === 'kritis') item.classList.add('border-red-200', 'bg-red-50');
                else item.classList.add('border-slate-200', 'bg-white');
            } else {
                item.classList.add('border-slate-200', 'bg-white');
            }
        });
    }

    urgenziItems.forEach(function (item) {
        const radio = item.querySelector('.urgensi-radio');
        if (radio) radio.addEventListener('change', updateUrgensiVisual);
    });
    updateUrgensiVisual();

    const lampiranInput = document.getElementById('lampiran');
    const lampiranError = document.getElementById('lampiran-error');
    const hapusCheckboxes = document.querySelectorAll('.lampiran-hapus');
    const existingCount = {{ $existingLampiran->count() }};

    function showLampiranError(message) {
        if (!lampiranError) return;
        if (message) {
            lampiranError.textContent = message;
            lampiranError.classList.remove('hidden');
        } else {
            lampiranError.textContent = '';
            lampiranError.classList.add('hidden');
        }
        if (lampiranInput) lampiranInput.setCustomValidity(message || '');
    }

    function validateLampiran() {
        if (!lampiranInput) return true;

        const files = Array.from(lampiranInput.files || []);
        const deletedCount = Array.from(hapusCheckboxes).filter(function (cb) { return cb.checked; }).length;
        const total = existingCount - deletedCount + files.length;
        const allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
        const maxSize = 5 * 1024 * 1024;

        if (files.length > 10) {
            showLampiranError('Maksimal 10 file lampiran.');
            return false;
        }

        if (total > 10) {
            showLampiranError('Total lampiran tidak boleh melebihi 10 file. Hapus beberapa lampiran lama terlebih dahulu.');
            return false;
        }

        for (const file of files) {
            if (file.size > maxSize) {
                showLampiranError('Ukuran file ' + file.name + ' melebihi 5 MB.');
                return false;
            }
            const ext = (file.name.split('.').pop() || '').toLowerCase();
            if (!allowedExt.includes(ext)) {
                showLampiranError('Tipe file ' + file.name + ' tidak diizinkan. Gunakan JPG, JPEG, PNG, WEBP, atau PDF.');
                return false;
            }
        }

        showLampiranError('');
        return true;
    }

    if (lampiranInput) {
        lampiranInput.addEventListener('change', validateLampiran);
        const form = lampiranInput.closest('form');
        if (form) {
            form.addEventListener('submit', function (event) {
                if (!validateLampiran()) {
                    event.preventDefault();
                    lampiranInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        }
    }

    hapusCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', validateLampiran);
    });
});
</script>
