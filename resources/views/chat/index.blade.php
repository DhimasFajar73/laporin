@extends('layouts.app')

@section('title', 'Pesan')
@section('heading', 'Pesan')
@section('subheading', 'Obrolan dengan rekan kerja')
@section('bare_content', '1')

{{-- Isi daftar dan percakapan digambar oleh resources/js/pesan.js. --}}
@section('content')
<div class="lap">
    <div class="c-kotak" data-pesan-app="{{ (int) auth()->id() }}" data-dasar="{{ route('chat.index', [], false) }}">
        <aside class="c-kiri" aria-label="Daftar pesan">
            <div class="c-atas">
                <div class="l-search"><x-ph name="magnifying-glass" /><input class="l-in" type="search" placeholder="Cari pesan" aria-label="Cari nama atau isi pesan" autocomplete="off"></div>
                <button type="button" class="l-btn dark" data-pesan-baru aria-label="Pesan baru"><x-ph name="plus" /><span>Baru</span></button>
            </div>
            <nav class="c-tab" aria-label="Saring pesan"></nav>
            <ul class="c-daftar" data-lenis-prevent>
                <li class="sr-only">Memuat pesan</li>
                @for($i = 0; $i < 5; $i++)
                    <li class="c-rangka-orang" aria-hidden="true"><span class="sk"></span><div><span class="sk" style="width:60%;height:14px"></span><span class="sk" style="width:85%;height:12px;margin-top:8px"></span></div></li>
                @endfor
            </ul>
        </aside>
        <section class="c-kanan" aria-label="Percakapan"></section>
    </div>

    <template id="ikon-pesan">
        @foreach([
            'regular' => ['arrow-down', 'arrow-left', 'bell', 'bell-slash', 'caret-right', 'check', 'checks', 'clock', 'copy', 'dots-three-vertical', 'download-simple', 'magnifying-glass', 'pencil-simple', 'plus', 'push-pin', 'push-pin-slash', 'sign-out', 'smiley', 'trash', 'users-three', 'warning', 'wifi-slash', 'x'],
            'fill' => ['paper-plane-right', 'push-pin', 'users-three'],
            'duotone' => ['camera', 'chat-circle-dots', 'clipboard-text', 'file-pdf', 'file-text', 'file-xls', 'image', 'user-plus', 'users-three'],
        ] as $tebal => $daftar)
            @foreach($daftar as $nama)
                <x-ph :name="$nama" :weight="$tebal" data-ikon="{{ $nama }}:{{ $tebal }}" />
            @endforeach
        @endforeach
    </template>
</div>
@endsection
