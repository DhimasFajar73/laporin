@php
    $qrMesin = $mesinTerpilih ?? null;

    $selectedLine = old('id_line_produksi', $laporan?->id_line_produksi ?? $qrMesin?->id_line_produksi ?? '');
    $selectedMesin = old('id_mesin', $laporan?->id_mesin ?? $qrMesin?->id_mesin ?? '');
    $selectedUrgensi = old('tingkat_urgensi', $laporan?->tingkat_urgensi ?? 'sedang');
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
            <p class="text-sm text-slate-500">Pilih line produksi dan mesin yang mengalami kerusakan.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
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
                        <option value="{{ $line->id_line_produksi }}" @selected((string) $selectedLine === (string) $line->id_line_produksi)>
                            {{ $line->gedung?->nama_gedung }} · {{ $line->nama_line_produksi }}
                        </option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"></i>
            </div>
            @error('id_line_produksi')
                <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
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
                            $isUnavailable = in_array($m->kondisi_mesin, ['maintenance', 'rusak_ringan', 'rusak_berat']);
                        @endphp
                        <option value="{{ $m->id_mesin }}" data-line-id="{{ $m->id_line_produksi }}"
                                @if($isUnavailable) disabled @endif
                                @selected((string) $selectedMesin === (string) $m->id_mesin)>
                            {{ $m->kode_mesin }} · {{ $m->nama_mesin }}
                            @if ($m->line) ({{ $m->line->kode_line }}) @endif
                            @if($isUnavailable) - [Maintenance/Rusak] @endif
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
{{-- SECTION: DESKRIPSI KERUSAKAN                  --}}
{{-- ============================================ --}}
<div>
    <div class="mb-5 flex items-center gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100">
            <i data-lucide="file-text" class="h-5 w-5 text-blue-600"></i>
        </div>
        <div>
            <h3 class="text-lg font-bold text-slate-900">Deskripsi Kerusakan</h3>
            <p class="text-sm text-slate-500">Jelaskan kondisi atau kerusakan mesin secara detail.</p>
        </div>
    </div>

    <div class="relative">
        <textarea name="deskripsi_kerusakan" id="deskripsi_kerusakan" rows="6" required minlength="15" maxlength="2000"
                  placeholder="Contoh: Mesin mengeluarkan suara tidak normal saat dioperasikan, ada asap dari bagian motor, dan getaran berlebih pada area poros utama..."
                  class="w-full resize-none rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm leading-relaxed text-slate-900 transition focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900">{{ old('deskripsi_kerusakan', $laporan?->deskripsi_kerusakan ?? '') }}</textarea>
        <div class="mt-2 flex items-center justify-between">
            <p class="text-xs text-slate-400">
                <i data-lucide="info" class="inline h-3 w-3 -mt-0.5"></i>
                Minimal 15 karakter. Semakin detail, semakin cepat ditangani.
            </p>
            <p class="text-xs text-slate-400"><span id="char-counter">0</span> / 2000</p>
        </div>
    </div>
    @error('deskripsi_kerusakan')
        <p class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>

{{-- ============================================ --}}
{{-- SCRIPT: Filter Mesin & Counter Karakter       --}}
{{-- ============================================ --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
    const lineSelect  = document.getElementById('id_line_produksi');
    const mesinSelect = document.getElementById('id_mesin');
    const mesinInfo   = document.getElementById('mesin-info');

    if (lineSelect && mesinSelect) {
        const allOptions = Array.from(mesinSelect.options);

        function updateMesinInfo(jumlah) {
            if (!mesinInfo) return;
            if (!lineSelect.value) mesinInfo.textContent = 'Pilih line produksi terlebih dahulu.';
            else if (jumlah === 0) mesinInfo.textContent = 'Belum ada mesin pada line produksi yang dipilih.';
            else mesinInfo.textContent = jumlah + ' mesin tersedia pada line ini.';
        }

        function filterMesin(keepCurrent) {
            const selectedLine = lineSelect.value;
            const currentMesin = keepCurrent ? mesinSelect.value : '';

            mesinSelect.innerHTML = '';
            const defaultOption = document.createElement('option');
            defaultOption.value = '';
            defaultOption.textContent = '-- Pilih Mesin --';
            mesinSelect.appendChild(defaultOption);

            let jumlahMesin = 0;

            allOptions.forEach(function (option) {
                if (!option.value) return;
                if (String(option.dataset.lineId) === String(selectedLine)) {
                    const clonedOption = option.cloneNode(true);
                    if (option.hasAttribute('disabled')) clonedOption.setAttribute('disabled', 'disabled');
                    if (keepCurrent && String(option.value) === String(currentMesin)) clonedOption.selected = true;
                    mesinSelect.appendChild(clonedOption);
                    jumlahMesin++;
                }
            });

            mesinSelect.disabled = !selectedLine;
            updateMesinInfo(jumlahMesin);
            if (!keepCurrent) mesinSelect.value = '';
        }

        lineSelect.addEventListener('change', function () { filterMesin(false); });
        filterMesin(true);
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
});
</script>