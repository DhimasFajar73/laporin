{{-- Hasil satu sesi: ringkasan, data per jam, dan riwayat perubahan. --}}
@php
    $kondisiLabel = config('laporin.machine_conditions', []);
@endphp

<div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
    @foreach([
        ['list-checks', 'Jam Terisi', $ringkasan['jam_terisi'] . ' / ' . count($slots), 'text-slate-900'],
        ['package', 'Produksi', number_format($ringkasan['produksi']), 'text-slate-900'],
        ['package-x', 'Reject', number_format($ringkasan['reject']), 'text-rose-600'],
        ['percent', 'Reject Rate', $ringkasan['reject_rate'] . '%', 'text-amber-600'],
    ] as [$ikon, $label, $nilai, $warna])
        <div data-reveal class="{{ $card }} p-4 sm:p-5">
            <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                <i data-lucide="{{ $ikon }}" class="h-3.5 w-3.5"></i> {{ $label }}
            </div>
            <p class="mt-2 text-2xl font-black tabular-nums {{ $warna }}">{{ $nilai }}</p>
        </div>
    @endforeach
</div>

<section data-reveal class="{{ $card }} overflow-hidden">
    <div class="border-b border-slate-100 p-4 sm:p-5">
        <h3 class="text-base font-extrabold text-slate-900">Hasil per Jam</h3>
        <p class="mt-0.5 text-xs text-slate-500">Produksi dan reject pada setiap jam shift.</p>
    </div>

    <div class="overflow-x-auto p-3 sm:p-5">
        <table class="table-standard w-full text-left text-sm">
            <thead>
                <tr>
                    <th>Jam</th>
                    <th>Produksi</th>
                    <th>Reject</th>
                    <th>Kondisi</th>
                    <th>Catatan</th>
                    @if($bisaUbah)<th></th>@endif
                </tr>
            </thead>
            <tbody>
                @foreach($slots as $slot)
                    @php $record = $dataPerJam->get($slot['jam_ke']); @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 font-bold text-slate-900">
                                <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-slate-900 text-[10px] font-black text-white">{{ $slot['jam_ke'] }}</span>
                                <span class="text-xs font-medium text-slate-500">{{ $slot['label'] }}</span>
                            </span>
                        </td>
                        @if($record)
                            <td class="whitespace-nowrap tabular-nums font-semibold text-slate-700">{{ number_format($record->jumlah_produksi) }}</td>
                            <td class="whitespace-nowrap tabular-nums font-semibold {{ $record->jumlah_reject > 0 ? 'text-rose-600' : 'text-slate-500' }}">{{ number_format($record->jumlah_reject) }}</td>
                            <td class="text-xs text-slate-600">{{ $kondisiLabel[$record->kondisi_mesin] ?? '-' }}</td>
                            <td class="break-words text-xs text-slate-600">{{ $record->catatan ?: '-' }}</td>
                            @if($bisaUbah)
                                <td class="text-right">
                                    <a href="{{ route('operator.machine-data.edit', $record) }}"
                                       class="inline-flex h-8 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 hover:text-slate-900"
                                       aria-label="Edit data jam ke-{{ $slot['jam_ke'] }}">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                        <span class="hidden sm:inline">Edit</span>
                                    </a>
                                </td>
                            @endif
                        @else
                            <td class="whitespace-nowrap text-xs text-slate-400">
                                {{ !$bisaUbah ? 'Tidak diisi' : ($slot['mulai']->isFuture() ? 'Belum dimulai' : 'Belum diisi') }}
                            </td>
                            <td></td>
                            <td></td>
                            <td></td>
                            @if($bisaUbah)<td></td>@endif
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if($perubahan->isNotEmpty())
    <section data-reveal class="{{ $card }} overflow-hidden">
        <div class="border-b border-slate-100 p-4 sm:p-5">
            <h3 class="text-base font-extrabold text-slate-900">Riwayat Perubahan Data</h3>
            <p class="mt-0.5 text-xs text-slate-500">Nilai sebelum dan sesudah setiap kali data diedit.</p>
        </div>

        <div class="overflow-x-auto p-3 sm:p-5">
            <table class="table-standard w-full text-left text-sm">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jam</th>
                        <th>Perubahan</th>
                        <th>Diubah Oleh</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($perubahan as $ubah)
                        <tr>
                            <td class="whitespace-nowrap tabular-nums text-slate-600">{{ $ubah->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td class="whitespace-nowrap font-semibold text-slate-900">Jam ke-{{ $ubah->dataMesin->jam_ke }}</td>
                            <td class="text-xs text-slate-600">
                                @foreach([
                                    'Produksi' => [number_format($ubah->produksi_sebelumnya), number_format($ubah->produksi_sesudahnya)],
                                    'Reject' => [number_format($ubah->reject_sebelumnya), number_format($ubah->reject_sesudahnya)],
                                    'Kondisi' => [$kondisiLabel[$ubah->kondisi_sebelumnya] ?? '-', $kondisiLabel[$ubah->kondisi_sesudahnya] ?? '-'],
                                    'Catatan' => [$ubah->catatan_sebelumnya ?: '-', $ubah->catatan_sesudahnya ?: '-'],
                                ] as $label => [$lama, $baru])
                                    @if($lama !== $baru)
                                        <p class="break-words">{{ $label }}: {{ $lama }} &rarr; <span class="font-semibold text-slate-900">{{ $baru }}</span></p>
                                    @endif
                                @endforeach
                            </td>
                            <td class="text-slate-600">{{ $ubah->user->nama_user ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif
