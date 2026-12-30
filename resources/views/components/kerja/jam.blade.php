@props(['sesi', 'tautan' => false, 'terpilih' => null])

{{--
    Strip jam shift: hijau sudah diisi, kuning terlewat, abu-abu sedang berjalan.
    Dengan :tautan setiap jam yang sudah mulai membuka isian jam tersebut.
--}}
@php
    use App\Support\Formatter;

    $slots = \App\Services\OperatorShiftService::buildHourSlots($sesi->shift_mulai_at, $sesi->shift_selesai_at);
    $data = $sesi->dataMesin->keyBy('jam_ke');
    $kini = now();
    $kolom = count($slots) > 9 ? (int) ceil(count($slots) / 2) : max(1, count($slots));
@endphp

<div class="k-jam" style="--n:{{ $kolom }}" @if($tautan) role="group" aria-label="Pilih jam" @endif>
    @foreach($slots as $slot)
        @php
            $record = $data->get($slot['jam_ke']);
            $keadaan = match (true) {
                $record !== null => 'isi',
                $kini->lessThan($slot['mulai']) => 'nanti',
                $kini->lessThan($slot['selesai']) => 'kini',
                default => 'kosong',
            };
            $isi = $record ? Formatter::angka($record->jumlah_produksi) : ['nanti' => '', 'kini' => 'Kini', 'kosong' => 'Belum diisi'][$keadaan];
            $menit = $slot['mulai']->diffInMinutes($slot['selesai']);
            $gaya = $keadaan === 'kini' ? '--p:' . round($slot['mulai']->diffInMinutes($kini) / max(1, $menit) * 100) . '%' : null;
            $nama = "Jam ke-{$slot['jam_ke']}, {$slot['mulai']->format('H:i')} sampai {$slot['selesai']->format('H:i')}, "
                . ($record ? $isi . ' produksi' : ['nanti' => 'belum mulai', 'kini' => 'sedang berjalan', 'kosong' => 'belum diisi'][$keadaan]);
            $url = $record
                ? route('operator.machine-data.edit', $record)
                : route('operator.machine-data.index', ['jam' => $slot['jam_ke']]);
        @endphp
        @if($tautan && $keadaan !== 'nanti')
            <a class="{{ $keadaan }}" href="{{ $url }}" aria-label="{{ $nama }}" @if($gaya) style="{{ $gaya }}" @endif @if($terpilih === $slot['jam_ke']) aria-current="true" @endif><small>{{ $slot['mulai']->format('H:i') }}</small><b>{{ $isi }}</b></a>
        @else
            <div class="{{ $keadaan }}" role="img" aria-label="{{ $nama }}" @if($gaya) style="{{ $gaya }}" @endif><small>{{ $slot['mulai']->format('H:i') }}</small><b>{{ $isi }}</b></div>
        @endif
    @endforeach
</div>
<div class="k-key"><span><i style="background:#bef264"></i>Sudah diisi, angka produksi</span><span><i style="background:#f59e0b"></i>Terlewat, belum diisi</span></div>
