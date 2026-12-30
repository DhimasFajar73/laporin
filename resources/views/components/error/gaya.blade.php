{{-- Ditulis langsung di halaman, bukan lewat Vite, supaya tetap tampil saat build atau server bermasalah. --}}
<style>{!! file_get_contents(resource_path('css/error.css')) !!}</style>
