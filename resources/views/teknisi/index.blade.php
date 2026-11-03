
@extends('layouts.app')

@section('content')

<div class="page-head">
    <div>
        <h2>Antrean Teknisi</h2>
        <p class="muted">
            Lihat gedung, lini produksi, dan shift laporan sebelum membuka detail pekerjaan.
        </p>
    </div>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tiket</th>
                    <th>Mesin</th>
                    <th>Gedung</th>
                    <th>Lini Produksi</th>
                    <th>Shift Laporan</th>
                    <th>Pelapor</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>

            <tbody>
                @forelse($laporan as $item)
                    @php
                        $waktuLapor = $item->tanggal_lapor;
                        $shiftLaporan = null;

                        if ($waktuLapor) {
                            $jamLapor = $waktuLapor->format('H:i:s');

                            $shiftLaporan = \App\Models\Shift::query()
                                ->where('status_aktif', true)
                                ->get()
                                ->first(function ($shift) use ($jamLapor) {
                                    $mulai = $shift->jam_mulai;
                                    $selesai = $shift->jam_selesai;

                                    if (!$mulai || !$selesai) {
                                        return false;
                                    }

                                    $jamMulai = substr($mulai, 0, 8);
                                    $jamSelesai = substr($selesai, 0, 8);

                                    if ($jamMulai <= $jamSelesai) {
                                        return $jamLapor >= $jamMulai
                                            && $jamLapor < $jamSelesai;
                                    }

                                    // Shift malam yang melewati tengah malam.
                                    return $jamLapor >= $jamMulai
                                        || $jamLapor < $jamSelesai;
                                });
                        }

                        $line = $item->line;
                        $gedung = $line?->gedung;
                    @endphp

                    <tr>
                        <td>
                            <strong>{{ $item->nomor_tiket ?? '-' }}</strong>
                            @if($waktuLapor)
                                <br>
                                <small class="muted">
                                    {{ $waktuLapor->format('d/m/Y H:i') }}
                                </small>
                            @endif
                        </td>

                        <td>
                            {{ $item->mesin?->nama_mesin ?? '-' }}
                        </td>

                        <td>
                            {{ $gedung?->nama_gedung ?? '-' }}
                        </td>

                        <td>
                            {{ $line?->nama_line_produksi ?? '-' }}
                        </td>

                        <td>
                            @if($shiftLaporan)
                                <strong>{{ $shiftLaporan->nama_shift }}</strong>
                                <br>
                                <small class="muted">
                                    {{ substr($shiftLaporan->jam_mulai, 0, 5) }}
                                    –
                                    {{ substr($shiftLaporan->jam_selesai, 0, 5) }}
                                </small>
                            @else
                                <span class="muted">Tidak teridentifikasi</span>
                            @endif
                        </td>

                        <td>
                            {{ $item->user?->nama_user ?? '-' }}
                        </td>

                        <td>
                            <span class="badge">
                                {{ $item->statusLabel() }}
                            </span>
                        </td>

                        <td class="actions">
                            <a class="btn btn-sm btn-primary"
                               href="{{ route('teknisi.laporan.show', $item) }}">
                                Buka Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="empty">
                            Antrean kosong.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $laporan->links('pagination.simple') }}
</div>

@endsection
