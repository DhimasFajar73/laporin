<article>
    <header><h3><i class="j-dot" style="--c:{{ $warna }}"></i>{{ $judul }}</h3><b>{{ $orang->count() }}</b></header>
    <small>{{ $ket }}</small>
    @if($orang->isEmpty())
        <p class="j-sepi">Belum ada yang masuk di shift ini.</p>
    @else
        <ul>
            @foreach($orang as $a)
                <li><span class="l-av" aria-hidden="true">{{ \App\Helpers\AvatarHelper::initials($a->user->nama_user ?: "?") }}</span><span>{{ $a->user->nama_user }}<small>{{ $a->user->role?->nama_role ?? 'Belum ada role' }}, {{ $a->jadwalRotasi->nama_jadwal }}</small></span></li>
            @endforeach
        </ul>
    @endif
</article>
