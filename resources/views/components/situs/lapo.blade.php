{{-- Lapo, maskot LaporIN. Robotnya sama dengan halaman error; angka di belakangnya diganti lambang LaporIN. --}}
@props(['rupa' => 'senang', 'kelas' => '', 'lambang' => false])
@php
    $semua = require resource_path('icons/robot.php');
    $r = $semua[$rupa];
    $antena = $r['antena'] ?? '<path d="M180 142v-16" fill="none" stroke="#64748b" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/><circle class="bola" cx="180" cy="118" r="11"/><circle cx="176" cy="114" r="3.4" fill="#fff" opacity=".85"/>';
@endphp
<div class="rb3 {{ $kelas }}" aria-hidden="true"><div class="miring"><div class="ayun">
        @if($lambang)@foreach([-64, -58, -52, -46] as $z)<div class="lp lambang" style="--z:{{ $z }}px"><svg viewBox="0 0 360 340"><use href="#tanda" x="72" y="-46" width="216" height="151" fill="var({{ $z === -46 ? '--lmb' : '--sisi' }})"/></svg></div>@endforeach @endif

        <div class="lp" style="--z:0px"><svg viewBox="0 0 360 340"><ellipse cx="180" cy="316" rx="120" ry="21" fill="#0f172a" opacity=".1"/><path d="M68 302v8c0 11 50 20 112 20s112-9 112-20v-8z" fill="var(--sisi)"/><ellipse cx="180" cy="302" rx="112" ry="20" fill="url(#g-als)"/><ellipse cx="180" cy="302" rx="94" ry="15.5" fill="none" stroke="var(--k1)" stroke-width="4"/><ellipse cx="180" cy="302" rx="62" ry="9" fill="url(#g-ban)"/></svg></div>
        <div class="lp badan" style="--z:14px"><svg viewBox="0 0 360 340"><rect x="149" y="276" width="24" height="26" rx="10" fill="#334155"/><rect x="153" y="279" width="5" height="16" rx="2.5" fill="#8292a8"/><rect x="187" y="276" width="24" height="26" rx="10" fill="#334155"/><rect x="191" y="279" width="5" height="16" rx="2.5" fill="#8292a8"/>{!! $r['tangan'] !!}<rect x="136" y="230" width="88" height="60" rx="26" fill="url(#g-lim)"/><path d="M150 243q8-7 20-7" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".7"/><circle cx="180" cy="267" r="12" fill="#41690c" opacity=".45"/><circle cx="180" cy="266" r="9" fill="url(#g-put)"/><circle class="bola" cx="180" cy="266" r="4.5"/></svg></div>
        <div class="lp kepala" style="--z:16px"><svg viewBox="0 0 360 340"><rect x="105" y="139" width="150" height="110" rx="48" fill="#7f90a8"/><rect x="92" y="172" width="26" height="42" rx="13" fill="url(#g-lim)"/><rect x="242" y="172" width="26" height="42" rx="13" fill="url(#g-lim)"/></svg></div>
        <div class="lp kepala" style="--z:30px"><svg viewBox="0 0 360 340">{!! $antena !!}<rect x="105" y="137" width="150" height="110" rx="48" fill="url(#g-put)"/></svg></div>
        <div class="lp kepala" style="--z:42px"><svg viewBox="0 0 360 340"><rect x="119" y="153" width="122" height="80" rx="35" fill="url(#g-vis)"/><path d="M133 172q6-12 22-13h34q-26 6-38 24-8 12-12 12-10-8-6-23z" fill="#fff" opacity=".1"/><ellipse cx="138" cy="210" rx="13" ry="9" fill="url(#g-pip)"/><ellipse cx="222" cy="210" rx="13" ry="9" fill="url(#g-pip)"/>{!! $r['muka'] !!}</svg></div>
        @if($r['mata'])<div class="lp kepala kelip" style="--z:43px"><svg viewBox="0 0 360 340">{!! $r['mata'] !!}</svg></div>@endif

        @if($r['topi'])<div class="lp kepala" style="--z:48px"><svg viewBox="0 0 360 340">{!! $r['topi'] !!}</svg></div>@endif

        @if($r['alat'])<div class="lp alat" style="--z:64px"><svg viewBox="0 0 360 340">{!! $r['alat'] !!}</svg></div>@endif

        @foreach($r['hias'] as [$z, $gambar, $jenis, $gaya])
            <div class="lp {{ $jenis }}" style="--z:{{ $z }}px;{{ $gaya }}"><svg viewBox="0 0 360 340">{!! $gambar !!}</svg></div>
        @endforeach
        {{ $slot }}
</div></div></div>
