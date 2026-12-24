@extends('layouts.app')

@section('title', 'Data Mesin')
@section('heading', 'Data Mesin')
@section('subheading', 'Isi hasil produksi setiap jam')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\Formatter;

    // Jam yang ternyata sudah diisi menampilkan data tersimpan, bukan isian lama.
    $isian = fn (string $nama) => $errors->has('jam_ke') && $record ? $record->$nama : old($nama, $record?->$nama);
    $jam = $slot ? $slot['mulai']->format('H:i') : null;
@endphp

<div class="lap">
    <x-kerja.sesi :sesi="$sesi" tautan :terpilih="$slot['jam_ke'] ?? null" />

    <div class="l-two">
        @if($slot)
            <form method="POST" action="{{ $record ? route('operator.machine-data.update', $record) : route('operator.machine-data.store') }}"
                  class="l-card k-data" data-periksa="data-mesin" @if($dipilih) data-dipilih @endif>
                @csrf
                @if($record) @method('PUT') @endif
                <input type="hidden" name="jam_ke" value="{{ $slot['jam_ke'] }}">

                <div class="l-head">
                    <div>
                        <h2>{{ $jam }} sampai {{ $slot['selesai']->format('H:i') }}</h2>
                        <p>Jam ke-{{ $slot['jam_ke'] }}{{ $record ? ', sudah diisi' : '' }}</p>
                    </div>
                    @if($record)<span class="status-tag bg-lime-100 text-lime-800">Mengubah data</span>@endif
                </div>
                <x-laporan.galat untuk="jam_ke" />

                <div class="l-fields two">
                    @foreach(['jumlah_produksi' => 'Produksi', 'jumlah_reject' => 'Reject'] as $nama => $label)
                        <div class="l-field">
                            <label class="l-label" for="{{ $nama }}">{{ $label }}</label>
                            <div class="k-num">
                                <button type="button" data-langkah="-1" aria-label="Kurangi {{ $label }}"><x-ph name="minus" /></button>
                                <input id="{{ $nama }}" name="{{ $nama }}" type="number" inputmode="numeric" min="0" max="1000000" step="1" required placeholder="0"
                                       value="{{ $isian($nama) }}" aria-describedby="galat-{{ $nama }}" @if($errors->has($nama)) aria-invalid="true" @endif>
                                <button type="button" data-langkah="1" aria-label="Tambah {{ $label }}"><x-ph name="plus" /></button>
                            </div>
                            <x-laporan.galat :untuk="$nama" />
                        </div>
                    @endforeach
                </div>
                <div class="k-live" aria-live="polite" hidden><span>Hasil baik <b data-baik></b></span><span>Reject rate <b data-rate></b></span></div>

                <fieldset class="l-field">
                    <legend class="l-label">Kondisi mesin <span>(opsional)</span></legend>
                    <div class="l-opts">
                        @foreach(config('laporin.machine_conditions', []) as $nilai => $label)
                            <label class="l-opt" style="--c:{{ Formatter::kondisiMesinBadge($nilai)['hex'] ?? '#94a3b8' }}">
                                <input type="radio" name="kondisi_mesin" value="{{ $nilai }}" @checked($isian('kondisi_mesin') === $nilai)><i></i><b>{{ $label }}</b>
                            </label>
                        @endforeach
                    </div>
                    <x-laporan.galat untuk="kondisi_mesin" />
                    @access('laporan.create')
                        <div class="k-rusak">
                            <span>Mesin perlu diperbaiki? Teknisi baru tahu setelah ada laporan kerusakan.</span>
                            <a href="{{ route('laporan.create', ['mesin' => $sesi->id_mesin]) }}">Buat laporan</a>
                        </div>
                    @endaccess
                </fieldset>

                <div class="l-field">
                    <label class="l-label" for="catatan">Catatan <span>(opsional)</span></label>
                    <textarea class="l-in" id="catatan" name="catatan" rows="2" maxlength="1000" placeholder="Contoh: berhenti 10 menit karena ganti mata pahat">{{ $isian('catatan') }}</textarea>
                    <x-laporan.galat untuk="catatan" />
                </div>

                <button type="submit" class="l-btn dark k-save">{{ $record ? 'Simpan perubahan' : "Simpan data {$jam}" }}</button>
            </form>
        @else
            <section class="l-card l-empty"><b>Shift belum dimulai</b>Jam pertama bisa diisi mulai pukul {{ $sesi->shift_mulai_at->format('H:i') }}.</section>
        @endif

        <div class="k-stack">
            <section class="l-card">
                <div class="l-head"><h2>Total shift ini</h2></div>
                <dl class="k-mini">
                    <div><dt>Produksi</dt><dd>{{ Formatter::angka($ringkasan['produksi']) }}</dd></div>
                    <div><dt>Reject</dt><dd>{{ Formatter::angka($ringkasan['reject']) }}</dd></div>
                    <div><dt>Reject rate</dt><dd>{{ Formatter::persen($ringkasan['reject_rate']) }}</dd></div>
                    <div><dt>Jam terisi</dt><dd>{{ $ringkasan['entri'] }}/{{ $jumlahJam }}</dd></div>
                </dl>
            </section>
            <section class="l-card">
                <div class="l-head"><h2>Data tersimpan</h2></div>
                @if($dataPerJam->isEmpty())
                    <p class="l-help">Belum ada data di shift ini.</p>
                @else
                    <ul class="k-list">
                        @foreach($dataPerJam as $data)
                            <li>
                                <span class="d-ic green"><x-ph name="check" /></span>
                                <span>
                                    <b>{{ $data->slot_mulai_at->format('H:i') }}, {{ Formatter::angka($data->jumlah_produksi) }} produksi</b>
                                    <small>{{ Formatter::angka($data->jumlah_reject) }} reject{{ $data->kondisi_mesin ? ', ' . mb_strtolower(Formatter::kondisiMesinBadge($data->kondisi_mesin)['label']) : '' }}</small>
                                </span>
                                <a class="l-x" href="{{ route('operator.machine-data.edit', $data) }}" aria-label="Ubah data {{ $data->slot_mulai_at->format('H:i') }}"><x-ph name="pencil-simple" /></a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
@endsection
