@extends('layouts.app')

@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')
@section('subheading', 'Kabar laporan dan akun')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\KabarNotifikasi;
@endphp

<div class="lap">
    <section class="l-daftar" data-total="{{ $daftar->total() }}" data-satuan="notifikasi">
        <div class="l-card l-list a-daftar n-daftar">
            <x-laporan.saringan :action="route('notifications.index')" :tab="$tab" cari="Cari nomor tiket atau isi kabar" label-cari="Cari notifikasi">
                @if($belum)
                    <div class="push">
                        <form method="POST" action="{{ route('notifications.mark-all-read') }}">
                            @csrf
                            <button type="submit" class="l-btn"><x-ph name="checks" />Tandai semua dibaca</button>
                        </form>
                    </div>
                @endif
            </x-laporan.saringan>

            <x-laporan.kerangka-baris class="l-muat" />

            <div class="l-rows" aria-live="polite" data-total-baru="{{ $daftar->total() }}">
                @if($daftar->isEmpty())
                    <div class="l-empty">
                        @if(request()->filled('search'))
                            <b>Tidak ada yang cocok</b>Coba nomor tiket atau kata lain.<br>
                            <a class="l-btn" href="{{ route('notifications.index') }}">Hapus pencarian</a>
                        @elseif($tab['aktif'] === 'belum')
                            <b>Semua sudah dibaca</b>Kabar baru akan muncul di sini.
                        @elseif($tab['aktif'] === 'sudah')
                            <b>Belum ada yang dibaca</b>Notifikasi yang sudah dibuka pindah ke sini.
                        @else
                            <b>Belum ada notifikasi</b>Kabar tentang laporan dan akun akan muncul di sini.
                        @endif
                    </div>
                @else
                    @foreach($daftar->groupBy(fn ($satu) => $satu->created_at->toDateString()) as $isi)
                        @php $hari = $isi->first()->created_at->locale('id'); @endphp
                        <section class="a-hari">
                            <h2>{{ $hari->isToday() ? 'Hari ini' : ($hari->isYesterday() ? 'Kemarin' : $hari->isoFormat('dddd, D MMMM')) }}<small>{{ $hari->isoFormat('D MMM YYYY') }}</small></h2>
                            <ul>
                                @foreach($isi as $satu)
                                    @php $kabar = KabarNotifikasi::tampilan($satu); @endphp
                                    <li @class(['n-baris', 'baru' => is_null($satu->read_at)])>
                                        <a href="{{ route('notifications.read', $satu->id) }}">
                                            <span class="d-ic {{ $kabar['nada'] }}"><x-ph :name="$kabar['ikon']" weight="duotone" /></span>
                                            <span class="n-isi"><b>{{ $kabar['judul'] }}</b><span>{{ $kabar['pesan'] }}</span></span>
                                            <span class="n-tag">@if($kabar['badge'])<x-status-tag :badge="$kabar['badge']" />@endif</span>
                                            <time datetime="{{ $satu->created_at->toIso8601String() }}">{{ $satu->created_at->format('H:i') }}</time>
                                        </a>
                                        @if(is_null($satu->read_at))
                                            <form method="POST" action="{{ route('notifications.mark-read', $satu->id) }}" data-tandai-baca>
                                                @csrf
                                                <button type="submit" title="Tandai dibaca" aria-label="Tandai dibaca: {{ $kabar['judul'] }}"><i></i><x-ph name="check" /></button>
                                            </form>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach

                    <x-laporan.halaman :laporan="$daftar" satuan="notifikasi" />
                @endif
            </div>
        </div>
    </section>
</div>
@endsection
