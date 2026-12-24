{{-- Hasil satu sesi: ringkasan, data per jam, dan perubahan data. --}}
@php
    use App\Support\Formatter;

    $terbanyak = max(1, (int) $dataPerJam->max('jumlah_produksi'));
@endphp

<div class="d-stats k-gap">
    <x-stat-card label="Jam terisi" :value="$ringkasan['jam_terisi'] . '/' . count($slots)" icon="list-checks" tone="indigo" />
    <x-stat-card label="Produksi" :value="Formatter::angka($ringkasan['produksi'])" icon="package" tone="blue" />
    <x-stat-card label="Reject" :value="Formatter::angka($ringkasan['reject'])" icon="x-circle" tone="red" />
    <x-stat-card label="Reject rate" :value="Formatter::persen($ringkasan['reject_rate'])" icon="percent" tone="amber" />
</div>

<section class="l-card k-gap">
    <div class="l-head"><h2>Hasil per jam</h2></div>
    <div class="k-rows">
        @foreach($slots as $slot)
            @php $record = $dataPerJam->get($slot['jam_ke']); @endphp
            <div class="k-row">
                <b>{{ $slot['mulai']->format('H:i') }}<span class="r smp"> - {{ $slot['selesai']->format('H:i') }}</span></b>
                @if($record)
                    <span class="k-bar" aria-hidden="true">
                        <i style="width:{{ round(($record->jumlah_produksi - $record->jumlah_reject) / $terbanyak * 100, 1) }}%"></i>
                        @if($record->jumlah_reject)<i style="width:{{ max(1.5, round($record->jumlah_reject / $terbanyak * 100, 1)) }}%"></i>@endif
                    </span>
                    <b>{{ Formatter::angka($record->jumlah_produksi) }}</b>
                    <span @class(['r', 'ada' => $record->jumlah_reject > 0])>{{ Formatter::angka($record->jumlah_reject) }} reject</span>
                    <span class="kon">@if($record->kondisi_mesin)<x-status-tag :badge="Formatter::kondisiMesinBadge($record->kondisi_mesin)" />@else<span class="r">-</span>@endif</span>
                    @if($bisaUbah)
                        <a class="l-x" href="{{ route('operator.machine-data.edit', $record) }}" aria-label="Ubah data {{ $slot['mulai']->format('H:i') }}"><x-ph name="pencil-simple" /></a>
                    @else
                        <span></span>
                    @endif
                    @if($record->catatan)<p>{{ $record->catatan }}</p>@endif
                @else
                    <span class="none">{{ !$bisaUbah ? 'Tidak diisi' : ($slot['mulai']->isFuture() ? 'Belum dimulai' : 'Belum diisi') }}</span>
                @endif
            </div>
        @endforeach
    </div>
</section>

@if($perubahan->isNotEmpty())
    <section class="l-card k-gap">
        <div class="l-head"><h2>Perubahan data</h2></div>
        <ul class="k-list">
            @foreach($perubahan as $ubah)
                @php
                    $kondisi = fn (?string $nilai) => $nilai ? Formatter::kondisiMesinBadge($nilai)['label'] : '-';
                    $isi = [
                        'Produksi' => [Formatter::angka($ubah->produksi_sebelumnya), Formatter::angka($ubah->produksi_sesudahnya)],
                        'Reject' => [Formatter::angka($ubah->reject_sebelumnya), Formatter::angka($ubah->reject_sesudahnya)],
                        'Kondisi' => [$kondisi($ubah->kondisi_sebelumnya), $kondisi($ubah->kondisi_sesudahnya)],
                        'Catatan' => [$ubah->catatan_sebelumnya ?: '-', $ubah->catatan_sesudahnya ?: '-'],
                    ];
                @endphp
                <li>
                    <span class="d-ic indigo"><x-ph name="note-pencil" weight="duotone" /></span>
                    <span>
                        @foreach($isi as $nama => [$lama, $baru])
                            @if($lama !== $baru)<b>{{ $nama }}: {{ $lama }} menjadi {{ $baru }}</b>@endif
                        @endforeach
                        <small>Jam {{ $ubah->dataMesin->slot_mulai_at->format('H:i') }}, diubah {{ Formatter::tanggal($ubah->created_at) }} oleh {{ $ubah->user?->nama_user ?? '-' }}</small>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@endif
