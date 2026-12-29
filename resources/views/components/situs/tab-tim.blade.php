@props(['kini'])
<div role="navigation" class="k-tab" aria-label="Halaman tim"><a href="{{ route('situs.tim') }}" @if($kini === 'kontak') aria-current="page" @endif>Permintaan demo</a><a href="{{ route('situs.tim', ['lihat' => 'masukan']) }}" @if($kini === 'masukan') aria-current="page" @endif>Masukan</a></div>
