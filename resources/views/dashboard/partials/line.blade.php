{{-- Kartu grafik garis; $slot opsional untuk filter di kanan judul. --}}
<section class="d-card fill {{ $class ?? '' }}">
    <div class="d-head">
        <div>
            <h2>{{ $title }}</h2>
            <p>{{ $sub }}</p>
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
    <div class="d-chart">
        <canvas role="img" aria-label="{{ $title }}: {{ $sub }}" data-chart="line" data-label="{{ $label }}"
                data-labels="{{ json_encode($labels) }}" data-values="{{ json_encode($values) }}"></canvas>
    </div>
</section>
