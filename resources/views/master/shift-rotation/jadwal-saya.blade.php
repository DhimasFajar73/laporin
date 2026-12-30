@extends('layouts.app')

@php use App\Support\Formatter; @endphp

@section('title', 'Jadwal Saya')
@section('heading', 'Jadwal Saya')
@section('subheading', 'Shift Anda tujuh hari ke depan')
@section('bare_content', '1')

@section('content')
<div class="lap">
    @unless($user->status_aktif)
        <div class="l-note" role="alert">
            <x-ph name="warning" weight="fill" />
            <div><b>Akun Anda nonaktif</b><p>Shift baru dihitung lagi setelah admin mengaktifkan akun Anda kembali.</p></div>
        </div>
    @endunless

    @forelse($anggotaRotasi as $anggota)
        @php
            $jadwal = $anggota->jadwalRotasi;
            $hari = collect($minggu[$anggota->id_anggota_rotasi]);
            $kini = $hari[0]['shift'];
            $berlaku = $user->status_aktif && $jadwal->status_aktif;
            // Pergantian terdekat: shift lain, atau libur bila hari ini bekerja.
            $ganti = $hari->first(fn ($h) => $h['shift']?->id_shift !== $kini?->id_shift);
            $jumlah = $hari->filter(fn ($h) => $h['shift'])->groupBy(fn ($h) => $h['shift']->id_shift);
            $jam = fn ($shift) => [substr($shift->jam_mulai, 0, 5), substr($shift->jam_selesai, 0, 5)];
        @endphp

        <div class="l-two @if($loop->first) l-atas @endif">
            <section class="k-hero">
                <div class="k-top">
                    <div>
                        <p class="k-kecil">Hari ini</p>
                        <h2>{{ $kini ? Formatter::shift($kini->nama_shift) : 'Tidak ada shift' }}</h2>
                        @if($kini)<p><i style="background:{{ $kini->warna ?? '#6366f1' }}"></i>{{ implode(' sampai ', $jam($kini)) }}</p>@endif
                    </div>
                </div>
                <p class="k-ganti">
                    @if(!$berlaku)
                        {{ $user->status_aktif ? 'Jadwal rotasi ini sedang nonaktif.' : 'Akun Anda sedang nonaktif.' }}
                    @elseif(!$ganti)
                        {{ $kini ? 'Shift Anda tetap sama sampai tujuh hari ke depan.' : 'Belum ada shift dalam tujuh hari ke depan.' }}
                    @elseif(!$ganti['shift'])
                        <b>Libur</b> mulai {{ $ganti['tanggal']->locale('id')->isoFormat('dddd, D MMMM') }}.
                    @else
                        {{ $kini ? 'Ganti' : 'Masuk' }} ke <b>{{ Formatter::shift($ganti['shift']->nama_shift) }}</b> mulai {{ $ganti['tanggal']->locale('id')->isoFormat('dddd, D MMMM') }}, pukul {{ $jam($ganti['shift'])[0] }}.
                    @endif
                </p>
            </section>

            <section class="l-card">
                <div class="l-head">
                    <h2>{{ $jadwal->nama_jadwal }}</h2>
                    <x-status-tag :badge="$jadwal->status_aktif
                        ? ['label' => 'Aktif', 'class' => 'bg-emerald-100 text-emerald-800', 'dot' => 'bg-emerald-500']
                        : ['label' => 'Nonaktif', 'class' => 'bg-red-50 text-red-700', 'dot' => 'bg-red-500']" />
                </div>
                <dl class="l-info k-dua">
                    <div><dt>Ganti shift</dt><dd>Setiap {{ $jadwal->interval_hari }} hari</dd></div>
                    <div><dt>Dimulai</dt><dd>{{ \Illuminate\Support\Carbon::parse($jadwal->tanggal_mulai)->locale('id')->isoFormat('D MMM YYYY') }}</dd></div>
                    @if($jadwal->jumlah_hari_libur > 0)
                        <div><dt>Libur</dt><dd>{{ $jadwal->jumlah_hari_libur }} hari setiap siklus</dd></div>
                    @endif
                </dl>
            </section>
        </div>

        @if($berlaku)
            <section class="l-card k-gap">
                <div class="l-head">
                    <h2>Tujuh hari ke depan</h2>
                    <span class="k-ket">
                        @foreach($jumlah as $grup)
                            <span class="l-who"><i class="k-dot" style="background:{{ $grup[0]['shift']->warna ?? '#6366f1' }}"></i>{{ $grup[0]['shift']->nama_shift }} {{ $grup->count() }} hari</span>
                        @endforeach
                    </span>
                </div>
                <ol class="k-week">
                    @foreach($hari as ['tanggal' => $tanggal, 'shift' => $shift])
                        <li @if($loop->first) class="now" aria-current="date" @endif>
                            <small>{{ $loop->first ? 'Hari ini' : $tanggal->locale('id')->isoFormat('dddd') }}</small>
                            <b>{{ $tanggal->locale('id')->isoFormat('D MMM') }}</b>
                            <div>
                                @if($shift)
                                    <b><i style="background:{{ $shift->warna ?? '#6366f1' }}"></i>{{ $shift->nama_shift }}</b>
                                    <small>{{ implode(' - ', $jam($shift)) }}</small>
                                @else
                                    <b><x-ph name="moon" />Libur</b>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    @empty
        <section class="l-card l-empty">
            <b>Belum ada jadwal</b>Anda belum masuk grup rotasi mana pun. Hubungi admin atau Leader Area untuk ditambahkan.
        </section>
    @endforelse
</div>
@endsection
