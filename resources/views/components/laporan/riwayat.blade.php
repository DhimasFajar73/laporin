@props(['laporan', 'analisis' => false])

{{-- $analisis menampilkan penyebab dan downtime (hanya untuk CEO). --}}
@php
    use App\Support\Formatter;

    $urut = collect()
        ->concat($laporan->verifikasi->map(fn ($v) => ['jenis' => 'verifikasi', 'data' => $v]))
        ->concat($laporan->riwayatPerbaikan->map(fn ($r) => ['jenis' => 'perbaikan', 'data' => $r]))
        ->concat($laporan->pengalihanTeknisi->map(fn ($p) => ['jenis' => 'pengalihan', 'data' => $p]))
        ->sortByDesc(fn ($item) => $item['data']->created_at)
        ->values();
@endphp

<section class="l-card">
    <div class="l-head"><h2>Riwayat proses</h2></div>
    <ol class="l-tl">
        @foreach($urut as ['jenis' => $jenis, 'data' => $data])
            @php
                $setuju = $jenis === 'verifikasi' && $data->hasil_verifikasi === 'disetujui';
                [$nada, $ikon, $judul, $oleh, $catatan] = match ($jenis) {
                    'verifikasi' => [
                        $setuju ? 'green' : 'red',
                        $setuju ? 'check' : 'x',
                        ($data->jenis_verifikasi === 'verifikasi_awal' ? 'Verifikasi Awal' : 'Verifikasi Akhir') . ($setuju ? ' disetujui' : ' ditolak'),
                        $data->leader?->nama_user,
                        ['' => $data->catatan_verifikasi],
                    ],
                    'pengalihan' => [
                        'blue', 'user-switch',
                        'Teknisi dialihkan ke ' . ($data->teknisiBaru?->nama_user ?? '-'),
                        $data->leader?->nama_user,
                        ['' => $data->alasan],
                    ],
                    default => [
                        'violet', 'wrench',
                        $data->status_pekerjaan === 'selesai'
                            ? 'Perbaikan selesai'
                            : config('laporin.report_statuses.' . $data->status_pekerjaan, config('laporin.repair_statuses.' . $data->status_pekerjaan, $data->status_pekerjaan)),
                        $data->teknisi?->nama_user,
                        [
                            'Tindakan: ' => $data->tindakan,
                            'Penyebab: ' => $analisis ? $data->penyebab : null,
                            'Downtime: ' => $analisis && $data->downtime_menit !== null ? $data->downtime_menit . ' menit' : null,
                            'Sparepart: ' => $data->sparepart_diganti,
                            'Catatan: ' => $data->catatan,
                        ],
                    ],
                };
            @endphp
            <li>
                <i class="d-ic {{ $nada }}"><x-ph :name="$ikon" /></i>
                <b>{{ $judul }}</b>
                <small>{{ $oleh ?? '-' }}, {{ Formatter::tanggal($data->created_at) }}</small>
                @foreach($catatan as $awalan => $isi)
                    @if(filled($isi))<p>{{ $awalan }}{{ $isi }}</p>@endif
                @endforeach
            </li>
        @endforeach
        <li>
            <i class="d-ic netral"><x-ph name="file-plus" /></i>
            <b>Laporan dibuat</b>
            <small>{{ $laporan->user?->nama_user ?? '-' }}, {{ Formatter::tanggal($laporan->tanggal_lapor) }}</small>
        </li>
    </ol>
</section>
