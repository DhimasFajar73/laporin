@extends('layouts.app')

@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('subheading', 'Siapa mengubah apa, dan kapan')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\AuditLogPresenter;
    use App\Support\DaftarLaporan;

    $bolehDetail = auth()->user()->hasPermission('audit.detail');
    $ekspor = auth()->user()->hasPermission('audit.export')
        ? route('system.audit-log.export', array_filter(request()->only(['search', 'status', 'waktu', 'start_date', 'end_date', 'module', 'action', 'role', 'user_id']), 'filled'))
        : null;
    $tag = $bolehDetail ? 'button' : 'div';
@endphp

<div class="lap">
    <section class="l-daftar" data-total="{{ $logs->total() }}" data-satuan="aktivitas">
        <div class="l-card l-list a-daftar">
            <x-laporan.saringan :action="route('system.audit-log.index')" :tab="$tab" :filter="$filter" cari="Cari nama, NIK, tiket, atau IP" label-cari="Cari aktivitas">
                @if($ekspor)
                    <div class="push"><a class="l-btn" href="{{ $ekspor }}"><x-ph name="download-simple" />Export CSV</a></div>
                @endif
                <x-slot:aksi>
                    @if($ekspor)
                        <a class="l-btn a-eks" href="{{ $ekspor }}"><x-ph name="download-simple" /><span>Export CSV</span></a>
                    @endif
                </x-slot:aksi>
                <x-slot:rentang>
                    <div class="a-rentang" @if($filter['waktu']['nilai'] !== 'x') hidden @endif>
                        @foreach(['start_date' => 'Dari', 'end_date' => 'Sampai'] as $nama => $label)
                            <label>{{ $label }} <input class="l-in" type="date" name="{{ $nama }}" data-tanggal="{{ $label }}" value="{{ $filter['waktu']['nilai'] === 'x' ? $tanggal[$loop->index] : '' }}" max="{{ today()->toDateString() }}"></label>
                        @endforeach
                    </div>
                </x-slot:rentang>
            </x-laporan.saringan>

            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $logs->total() }}">
                @if($logs->isEmpty())
                    <div class="l-empty">
                        @if(DaftarLaporan::tersaring($filter, $tab))
                            <b>Tidak ada aktivitas yang cocok</b>Ubah kata kunci atau filternya.<br>
                            <a class="l-btn" href="{{ route('system.audit-log.index') }}">Hapus semua filter</a>
                        @else
                            <b>Belum ada aktivitas</b>Perubahan data dan login tercatat di sini.
                        @endif
                    </div>
                @else
                    @foreach($logs->groupBy(fn ($log) => $log->created_at->toDateString()) as $isi)
                        @php $hari = $isi->first()->created_at->locale('id'); @endphp
                        <section class="a-hari">
                            <h2>{{ $hari->isToday() ? 'Hari ini' : ($hari->isYesterday() ? 'Kemarin' : $hari->isoFormat('dddd, D MMMM')) }}<small>{{ $hari->isoFormat('D MMM YYYY') }}</small></h2>
                            <ul>
                                @foreach($isi as $log)
                                    @php
                                        [$ikon, $nada] = AuditLogPresenter::tampilan($log->action);
                                        [$kata, $objek] = AuditLogPresenter::kalimat($log);
                                        $catatan = $log->status === 'failed' ? $log->description : null;
                                    @endphp
                                    <li>
                                        <{{ $tag }} class="a-baris" @if($bolehDetail) type="button" data-log="{{ route('system.audit-log.show', $log) }}" aria-haspopup="dialog" @endif>
                                            <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('H:i') }}</time>
                                            <span class="d-ic {{ $nada }}"><x-ph :name="$ikon" weight="duotone" /></span>
                                            <span class="a-isi"><span><b>{{ $log->actorName() }}</b> {{ $kata }}@if($objek) <b>{{ $objek }}</b>@endif</span><small>{{ implode(', ', array_filter([$log->moduleLabel(), AuditLogPresenter::jumlahPerubahan($log), $catatan ? rtrim(lcfirst($catatan), '.') : null])) }}</small></span>
                                            <span class="a-role">{{ $log->actor_type === 'system' ? 'Otomatis' : $log->actorRole() }}</span>
                                            <span class="a-st">@if($log->status === 'failed')<span class="status-tag bg-red-100 text-red-800"><i class="bg-red-500"></i>Gagal</span>@endif</span>
                                            @if($bolehDetail)<x-ph name="caret-right" />@endif
                                        </{{ $tag }}>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach

                    <x-laporan.halaman :laporan="$logs" satuan="aktivitas" />
                @endif
            </div>
        </div>
    </section>

    @if($bolehDetail)
        <x-laporan.ikon-skrip :ikon="['caret-left' => 'regular', 'caret-right' => 'regular']" />
    @endif
</div>
@endsection
