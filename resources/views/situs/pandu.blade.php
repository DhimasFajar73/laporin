@if($demo = session('demo'))
@php
    $peran = \App\Support\Demo\Skenario::PERAN;
    $ini = $peran[$demo['peran']];
    $jumlah = count($ini['langkah']);
    $tuntas = $demo['langkah'] >= $jumlah;
    $kini = $ini['langkah'][$demo['langkah']] ?? null;
@endphp
{{-- Pemandu demo: skenario role yang sedang dicoba. Kemajuannya dicatat RuangDemo. --}}
<details class="pd" id="pandu" @if($tuntas) data-tuntas @endif data-uji="{{ $demo['uji'] }}-{{ $demo['langkah'] }}">
    <summary>
        <span class="pd-cincin" style="--p: {{ $demo['langkah'] / $jumlah }}">@if($tuntas)<x-ph name="check" />@else{{ $demo['langkah'] }}/{{ $jumlah }}@endif</span>
        <span class="pd-kini"><small>Demo sebagai {{ $ini['nama'] }}</small><b>{{ $tuntas ? 'Skenario selesai' : $kini[1] }}</b></span>
        <x-ph name="caret-down" class="pd-panah" />
    </summary>
    <div class="pd-isi">
        <h2>{{ $ini['judul'] }}</h2>
        <ol>
            @foreach($ini['langkah'] as $i => [, $teks, $alamat])
                <li @class(['sudah' => $i < $demo['langkah'], 'kini' => $i === $demo['langkah']])>
                    <i>@if($i < $demo['langkah'])<x-ph name="check" />@else{{ $i + 1 }}@endif</i>
                    <span>{{ $teks }}</span>
                    @if($i === $demo['langkah'])<a href="{{ $alamat }}">Buka</a>@endif
                </li>
            @endforeach
        </ol>
        @if($tuntas)
            <form method="POST" action="{{ route('demo.keluar') }}">@csrf<input type="hidden" name="masukan" value="1"><button type="submit" class="pd-utama">Beri masukan</button></form>
        @endif
        <p>{{ $tuntas ? 'Lanjut sebagai role lain. Data yang tadi Anda buat ikut terbawa.' : 'Bebas mencoba yang lain juga. Ini data contoh, hanya Anda yang melihatnya.' }} <span>Kalau diminta password, isi</span> <b>{{ \App\Support\Demo\DataDemo::SANDI }}</b>.</p>
        <div class="pd-peran">
            @foreach($peran as $kunci => $satu)
                @continue($kunci === $demo['peran'])
                <form method="POST" action="{{ route('demo.mulai', $kunci) }}">@csrf<button type="submit">{{ $satu['nama'] }}</button></form>
            @endforeach
        </div>
        <form method="POST" action="{{ route('demo.keluar') }}">@csrf<button type="submit" class="pd-keluar">Keluar dari demo</button></form>
    </div>
</details>
<script>
    (function (d) {
        // Terbuka sendiri hanya di awal dan saat skenarionya selesai.
        var kunci = 'pandu:' + d.dataset.uji, lihat;
        try { lihat = sessionStorage.getItem(kunci); sessionStorage.setItem(kunci, '1'); } catch (e) {}
        var lebar = matchMedia('(min-width: 1024px)').matches;
        if (!lihat && (d.hasAttribute('data-tuntas') || (lebar && /-0$/.test(kunci)))) d.open = true;
        document.addEventListener('click', function (e) { if (d.open && !lebar && !d.contains(e.target)) d.open = false; });
        // Unduhan tidak membuka halaman baru, jadi kemajuannya ditanyakan sendiri.
        document.addEventListener('click', function (e) {
            if (!e.target.closest('a[href*="export"]')) return;
            var kali = 0, tanya = setInterval(function () {
                if (++kali > 12) return clearInterval(tanya);
                fetch('/demo/langkah').then(function (r) { return r.json(); }).then(function (j) {
                    if (j.langkah > {{ $demo['langkah'] }}) { clearInterval(tanya); location.reload(); }
                });
            }, 1500);
        });
    })(document.getElementById('pandu'));
</script>
@endif
