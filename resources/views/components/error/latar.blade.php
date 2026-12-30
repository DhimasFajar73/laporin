{{-- Pemandangan pabrik di belakang robot. kecil: di dalam panel, tanpa roda gigi. --}}
@props(['kecil' => false])
<div @class(['latar', 'kecil' => $kecil]) aria-hidden="true">
    @foreach($kecil ? ['a1', 'a2'] : ['a1', 'a2', 'a3'] as $awan)
        <svg class="awan {{ $awan }}" viewBox="0 0 220 80"><path d="M40 72a28 28 0 0 1 4-56 44 44 0 0 1 80-4 36 36 0 0 1 56 22 20 20 0 0 1 2 38z" fill="#fff"/></svg>
    @endforeach
    @unless($kecil)
        <svg class="roda" style="left:6%;top:16%;width:150px" viewBox="-50 -50 100 100"><g fill="var(--jauh)"><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(0)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(45)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(90)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(135)"/><circle r="37"/></g><circle r="17" fill="var(--langit2)"/></svg>
        <svg class="roda" style="left:88%;top:30%;width:210px" viewBox="-50 -50 100 100"><g fill="var(--jauh)"><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(0)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(45)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(90)"/><rect x="-8" y="-49" width="16" height="98" rx="4" transform="rotate(135)"/><circle r="37"/></g><circle r="17" fill="var(--langit2)"/></svg>
    @endunless
    <svg class="pabrik" viewBox="0 0 1600 420" preserveAspectRatio="xMidYMax slice">
    <g fill="var(--jauh)"><path d="M0 250l90-50v50l90-50v50l90-50v220H0z"/><path d="M330 130h46l8 290H322z"/><path d="M410 170h40l8 250h-56z"/><path d="M980 260l100-56v56l100-56v56l100-56v216H980z"/><path d="M1330 110h48l9 310h-66z"/><rect x="1420" y="220" width="180" height="200" rx="10"/><rect x="560" y="250" width="330" height="170" rx="12"/></g>
    <g fill="var(--dekat)"><path d="M120 330l80-44v44l80-44v44l80-44v134H120z"/><rect x="640" y="310" width="210" height="110" rx="10"/><path d="M1130 320h200v100h-200zM1150 260h34l5 60h-44z"/><rect x="1390" y="310" width="210" height="110" rx="10"/></g>
    <g fill="var(--langit2)" opacity=".75"><rect x="146" y="352" width="24" height="26" rx="5"/><rect x="190" y="352" width="24" height="26" rx="5"/><rect x="234" y="352" width="24" height="26" rx="5"/><rect x="278" y="352" width="24" height="26" rx="5"/><rect x="664" y="334" width="24" height="26" rx="5"/><rect x="704" y="334" width="24" height="26" rx="5"/><rect x="744" y="334" width="24" height="26" rx="5"/><rect x="784" y="334" width="24" height="26" rx="5"/><rect x="1156" y="346" width="24" height="26" rx="5"/><rect x="1200" y="346" width="24" height="26" rx="5"/><rect x="1244" y="346" width="24" height="26" rx="5"/><rect x="1288" y="346" width="24" height="26" rx="5"/><rect x="1416" y="334" width="24" height="26" rx="5"/><rect x="1460" y="334" width="24" height="26" rx="5"/><rect x="1504" y="334" width="24" height="26" rx="5"/><rect x="1548" y="334" width="24" height="26" rx="5"/></g>
    <rect y="396" width="1600" height="24" fill="var(--lantai)"/></svg>
</div>
