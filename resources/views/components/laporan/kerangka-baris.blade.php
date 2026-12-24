{{-- Pengganti isi daftar selama data masih dimuat di jaringan lambat. --}}
<div {{ $attributes }}>
    <span class="sr-only">Memuat laporan</span>
    @for($i = 0; $i < 5; $i++)
        <div class="sk-row" aria-hidden="true">
            <div><span class="sk" style="width:85%;height:16px"></span><span class="sk" style="width:50%;height:12px;margin-top:8px"></span></div>
            <span class="sk" style="width:75%;height:14px"></span>
            <span class="sk" style="width:70px;height:26px"></span>
            <span class="sk" style="width:130px;height:26px"></span>
        </div>
    @endfor
</div>
