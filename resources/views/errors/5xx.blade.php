{{-- 502, 504, dan sejenisnya: isinya sama dengan 500, kodenya mengikuti galatnya. --}}
@include('errors.500', ['kode' => (string) $exception->getStatusCode()])
