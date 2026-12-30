{{-- Kartu grafik per hari. $kata menjadi kalimat di samping angka besar, misalnya "laporan masuk dalam 7 hari". --}}
<section class="d-card fill {{ $class ?? '' }}">
    <div class="d-head">
        <div>
            <h2>{{ $title }}</h2>
            <p class="sr-only">{{ $sub }}</p>
        </div>
        @isset($filter)
            <form class="d-dates" method="GET" action="{{ route('dashboard') }}">
                <input type="date" name="start_date" value="{{ $filter[0] }}" aria-label="Dari tanggal" required>
                <span>sampai</span>
                <input type="date" name="end_date" value="{{ $filter[1] }}" aria-label="Sampai tanggal" required>
                <button type="submit">Terapkan</button>
            </form>
        @endisset
    </div>
    <div class="d-chart g-ganti" data-chart="line" data-label="{{ $label }}" data-kata="{{ $kata }}"
         data-labels="{{ json_encode($labels) }}" data-values="{{ json_encode($values) }}"></div>
</section>
