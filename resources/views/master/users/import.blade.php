@extends('layouts.app')

@section('title', 'Import User')
@section('heading', 'Import Excel')
@section('subheading', 'Tambah atau perbarui banyak user sekaligus')
@section('bare_content', '1')

@section('content')
@php
    use App\Support\ImporUser;

    $wajib = ['nama_user', 'role'];
    $jenisIsian = ['email' => 'email', 'nomor_telepon' => 'tel'] + array_fill_keys(ImporUser::KOLOM_TANGGAL, 'date');
    $pilihan = ['status' => ['Aktif', 'Nonaktif'], 'wajib_ganti_password' => ['Ya', 'Tidak']];
    $tanpaRole = $baris->filter(fn ($b) => !$b['nikLama'] && !$b['role'])->count();
@endphp

<div class="lap">
    <x-konfirmasi-sandi />
    <x-laporan.kembali :url="route('master.users.index')" ke="daftar user" />

    <div class="l-two l-atas">
        <div class="u-col">
            <form method="POST" action="{{ route('master.users.import') }}" enctype="multipart/form-data" class="l-card" data-periksa="impor-user">
                @csrf
                <div class="l-head"><h2>Pilih file</h2></div>
                <label class="l-drop">
                    <span class="d-ic green"><x-ph name="file-xls" weight="duotone" /></span>
                    <span><b data-nama-file>Pilih atau tarik file ke sini</b><small>.xlsx, .xls, atau .csv, maksimal 10 MB</small></span>
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required aria-describedby="galat-file">
                </label>
                <x-laporan.galat untuk="file" />
                <div class="l-actions"><button type="submit" class="l-btn dark m-save">Import sekarang</button></div>
            </form>

            @if($hasil)
                <section class="l-card" aria-live="polite">
                    <div class="l-head"><h2>Hasil import</h2></div>
                    <div class="u-angka">
                        <div><b>{{ $hasil['baru'] }}</b><small>User baru</small></div>
                        <div><b>{{ $hasil['diperbarui'] }}</b><small>Diperbarui</small></div>
                        <div><b data-jumlah-tertunda>{{ $jumlahTertunda }}</b><small>Perlu dilengkapi</small></div>
                    </div>
                    @unless($jumlahTertunda)<a class="l-btn u-ke-daftar" href="{{ route('master.users.index') }}">Lihat daftar user</a>@endunless
                </section>
            @endif

            @if($jumlahTertunda)
                <form method="POST" action="{{ route('master.users.import.lengkapi') }}" class="l-card" id="lengkapi" data-periksa="lengkapi">
                    @csrf
                    <div class="l-head"><div>
                        <h2>Perlu dilengkapi</h2>
                        <p><span data-jumlah-tertunda>{{ $jumlahTertunda }}</span> baris belum masuk. Isi yang kurang di sini, tidak perlu import ulang.@if($jumlahTertunda > $baris->count()) Tampil {{ $baris->count() }} baris dulu, sisanya muncul setelah ini disimpan.@endif</p>
                    </div></div>

                    @if($tanpaRole > 1)
                        <div class="u-semua">
                            <label class="l-label" for="role-semua">Isi role untuk {{ $tanpaRole }} baris yang kosong sekaligus</label>
                            <select class="l-in" id="role-semua">
                                <option value="">Pilih role</option>
                                @foreach($roles as $role)<option>{{ $role }}</option>@endforeach
                            </select>
                        </div>
                    @endif

                    <ul class="u-lkp">
                        @foreach($baris as $b)
                            @php $nama = $b['data']['nama_user']; @endphp
                            <li data-baris>
                                <header>
                                    <span><b data-nama-baris>{{ $nama ?: 'Tanpa nama' }}</b><small>{{ $b['asal'] }}@if($b['nikLama']), memperbarui {{ $b['nikLama'] }}@endif</small></span>
                                    <em><x-ph name="check" />Siap disimpan</em>
                                    <button type="button" class="l-x" data-buang="{{ route('master.users.import.destroy', $b['id']) }}" aria-label="Buang {{ $nama ?: 'baris tanpa nama' }}" title="Buang baris ini"><x-ph name="trash" /></button>
                                </header>
                                <div class="l-fields">
                                    @foreach(ImporUser::KOLOM as $kunci => [$label])
                                        @continue(!in_array($kunci, $wajib, true) && !isset($b['galat'][$kunci]))
                                        @php
                                            $isian = "baris[{$b['id']}][{$kunci}]";
                                            $id = "b{$b['id']}-{$kunci}";
                                            $galat = $b['galat'][$kunci] ?? '';
                                            $opsi = $kunci === 'role' ? $roles : ($pilihan[$kunci] ?? null);
                                            // Password yang salah tidak ditampilkan kembali.
                                            $nilai = match (true) {
                                                $kunci === 'role' => $b['role'],
                                                $kunci === 'password', $galat !== '' && in_array($kunci, ImporUser::KOLOM_TANGGAL, true) && !strtotime($b['data'][$kunci]) => '',
                                                default => $b['data'][$kunci],
                                            };
                                            $harus = $kunci === 'nama_user' || $kunci === 'alasan_nonaktif' || ($kunci === 'role' && !$b['nikLama']);
                                        @endphp
                                        <div class="l-field">
                                            <label class="l-label" for="{{ $id }}">{{ $kunci === 'nama_user' ? 'Nama' : $label }}@unless($harus) <span>(boleh kosong)</span>@endunless</label>
                                            @if($opsi)
                                                <select class="l-in" name="{{ $isian }}" id="{{ $id }}" data-kunci="{{ $kunci }}" @if($harus) data-harus="{{ $label }} kosong." @endif aria-describedby="galat-{{ $id }}" @if($galat) aria-invalid="true" @endif>
                                                    <option value="">{{ $kunci !== 'role' ? 'Kosongkan' : ($harus ? 'Pilih role' : 'Tidak diubah') }}</option>
                                                    @foreach($opsi as $o)<option @selected($nilai === $o)>{{ $o }}</option>@endforeach
                                                </select>
                                            @else
                                                <input class="l-in" type="{{ $jenisIsian[$kunci] ?? 'text' }}" name="{{ $isian }}" id="{{ $id }}" value="{{ $nilai }}" data-kunci="{{ $kunci }}" @if($harus) data-harus="{{ $kunci === 'nama_user' ? 'Nama' : $label }} kosong." @endif autocomplete="off" aria-describedby="galat-{{ $id }}" @if($galat) aria-invalid="true" @endif>
                                            @endif
                                            <p class="l-err" id="galat-{{ $id }}" data-galat="{{ $isian }}">{{ $galat }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    <div class="l-actions"><button type="submit" class="l-btn dark m-save" data-simpan-lengkap>Simpan yang lengkap</button></div>
                </form>
            @endif
        </div>

        <section class="l-card">
            <div class="l-head"><div><h2>Kolom di file Excel</h2><p>Baris pertama berisi nama kolom seperti ini.</p></div></div>
            <table class="u-kolom">
                <tbody>
                    @foreach(ImporUser::KOLOM as $kunci => [$label, $keterangan])
                        <tr><td>{{ $label }}@if(in_array($kunci, $wajib, true))<em>Wajib</em>@endif</td><td>{{ $keterangan }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>
</div>
@endsection
