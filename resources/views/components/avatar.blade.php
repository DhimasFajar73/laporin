
@props(['user', 'size' => 'md'])

@php
    use App\Helpers\AvatarHelper;

    $nama = $user->nama_user ?? 'User';
    $initials = AvatarHelper::initials($nama);
    $fotoUrl = $user->foto_profil_url ?? null;

    /*
    |--------------------------------------------------------------------------
    | Mengambil Penempatan Line Berdasarkan Role
    |--------------------------------------------------------------------------
    */

    $roleName = strtolower($user->role->nama_role ?? '');

    $relation = match ($roleName) {
        'operator produksi', 'operator' => 'operatorLines',
        'leader area', 'leader' => 'leaderLines',
        'teknisi', 'technician' => 'teknisiLines',
        'maintenance support' => 'maintenanceSupportLines',
        'data entry' => 'dataEntryLines',
        default => null,
    };

    $penempatan = $relation
        ? $user->{$relation}()->with('line')->first()
        : null;

    $namaLine = $penempatan?->line?->nama_line_produksi;

    $title = $namaLine
        ? $nama . ' - ' . $namaLine
        : $nama;

    $sizeClasses = match($size) {
        'xs' => 'w-6 h-6 text-[10px]',
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-10 h-10 text-sm',
        'lg' => 'w-14 h-14 text-lg',
        'xl' => 'w-20 h-20 text-2xl',
        default => 'w-10 h-10 text-sm',
    };
@endphp

@if($fotoUrl)
    {{-- Kalau user sudah upload foto --}}
    <img src="{{ $fotoUrl }}"
         alt="{{ $nama }}"
         title="{{ $title }}"
         data-inisial="{{ $initials }}"
         onerror="this.outerHTML = `<div class='inline-flex items-center justify-center rounded-lg bg-slate-900 text-brand-300 font-semibold shrink-0 {{ $sizeClasses }}'>${this.dataset.inisial.replace(/[&<]/g, '')}</div>`"
         class="inline-block rounded-lg object-cover shrink-0 {{ $sizeClasses }}">
@else
    {{-- Default: sama kayak navbar (slate-900 + brand-300) --}}
    <div class="inline-flex items-center justify-center rounded-lg bg-slate-900 text-brand-300 font-semibold shrink-0 {{ $sizeClasses }}"
         title="{{ $title }}">
        {{ $initials }}
    </div>
@endif
