@props(['riwayat', 'hasil' => false])

{{--
    Sesi yang sudah selesai: tabel, dan kartu di layar <1200px.
    :hasil menampilkan produksi dan reject, tanpa itu waktu check in dan out.
--}}
@php
    use App\Support\Formatter;

    $bisaBuka = auth()->user()->hasPermission('operator.machine_data');
    $baris = $riwayat->map(fn ($r) => [
        'url' => $bisaBuka ? route('operator.machine-usage.show', $r) : null,
        'tanggal' => $r->tanggal_shift->locale('id')->isoFormat('D MMM YYYY'),
        'mesin' => $r->mesin?->nama_mesin ?? '-',
        'kode' => $r->mesin?->kode_mesin ?? '-',
        'shift' => $r->shift?->nama_shift ?? '-',
        'warna' => $r->shift?->warna ?? '#6366f1',
        'waktu' => $r->check_in_at->format('H:i') . ' - ' . ($r->check_out_at?->format('H:i') ?? '-'),
        'durasi' => Formatter::durasi($r->durasiKerjaMenit()),
        'keluar' => [
            'label' => $r->checkOutJenisLabel(),
            'class' => $r->check_out_jenis === $r::CHECKOUT_OTOMATIS ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700',
        ],
        'ada' => $r->data_mesin_count > 0,
        'produksi' => Formatter::angka((int) $r->total_produksi),
        'reject' => Formatter::angka((int) $r->total_reject),
    ]);
@endphp

<section {{ $attributes->class('l-card') }}>
    <div class="l-head"><h2>{{ $hasil ? 'Sesi sebelumnya' : 'Riwayat sesi' }}</h2></div>

    @if($riwayat->isEmpty())
        <div class="l-empty"><b>Belum ada sesi yang selesai.</b>Sesi muncul di sini setelah check out.</div>
    @else
        <div class="k-tblw">
            <table class="l-table k-tbl">
                <thead>
                    <tr>
                        @foreach($hasil ? ['Tanggal', 'Mesin', 'Shift', 'Dipakai', 'Produksi', 'Reject'] : ['Tanggal', 'Mesin', 'Shift', 'Check in dan out', 'Durasi', 'Check out'] as $judul)
                            <th scope="col">{{ $judul }}</th>
                        @endforeach
                        @if($hasil)<th scope="col"><span class="sr-only">Buka</span></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($baris as $b)
                        <tr @if($b['url']) data-href="{{ $b['url'] }}" @endif>
                            <td class="nw">@if($b['url'])<a href="{{ $b['url'] }}">{{ $b['tanggal'] }}</a>@else{{ $b['tanggal'] }}@endif</td>
                            <td>{{ $b['mesin'] }}<small>{{ $b['kode'] }}</small></td>
                            <td><span class="l-who"><i class="k-dot" style="background:{{ $b['warna'] }}"></i>{{ $b['shift'] }}</span></td>
                            <td class="nw">{{ $b['waktu'] }}</td>
                            @if(!$hasil)
                                <td class="nw">{{ $b['durasi'] }}</td>
                                <td><x-status-tag :badge="$b['keluar']" :dot="false" /></td>
                            @elseif($b['ada'])
                                <td>{{ $b['produksi'] }}</td>
                                <td>{{ $b['reject'] }}</td>
                            @else
                                <td colspan="2" class="none">Tidak ada data</td>
                            @endif
                            @if($hasil)<td class="act"><x-ph name="caret-right" /></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="k-cards">
            @foreach($baris as $b)
                @php $judul = $hasil ? $b['mesin'] : $b['tanggal']; @endphp
                <article class="k-card" @if($b['url']) data-href="{{ $b['url'] }}" @endif>
                    <header>
                        <span>
                            <b>@if($b['url'])<a href="{{ $b['url'] }}">{{ $judul }}</a>@else{{ $judul }}@endif</b>
                            <small>{{ $hasil ? $b['tanggal'] : "{$b['mesin']}, {$b['kode']}" }}</small>
                        </span>
                        @if($hasil)
                            <span class="l-who"><i class="k-dot" style="background:{{ $b['warna'] }}"></i>{{ $b['shift'] }}</span>
                        @else
                            <x-status-tag :badge="$b['keluar']" :dot="false" />
                        @endif
                    </header>
                    <dl>
                        @if($hasil)
                            <div><dt>Dipakai</dt><dd>{{ $b['waktu'] }}</dd></div>
                            <div><dt>Produksi</dt><dd>{{ $b['ada'] ? $b['produksi'] : '-' }}</dd></div>
                            <div><dt>Reject</dt><dd>{{ $b['ada'] ? $b['reject'] : '-' }}</dd></div>
                        @else
                            <div><dt>Shift</dt><dd>{{ $b['shift'] }}</dd></div>
                            <div><dt>Waktu</dt><dd>{{ $b['waktu'] }}</dd></div>
                            <div><dt>Durasi</dt><dd>{{ $b['durasi'] }}</dd></div>
                        @endif
                    </dl>
                </article>
            @endforeach
        </div>

        <x-laporan.halaman :laporan="$riwayat" satuan="sesi" />
    @endif
</section>
