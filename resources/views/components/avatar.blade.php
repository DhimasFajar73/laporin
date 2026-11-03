@props(['user', 'size' => 'md'])

@php
    use App\Helpers\AvatarHelper;

    $nama = $user->nama_user ?? 'User';
    $initials = AvatarHelper::initials($nama);
    $fotoUrl = $user->foto_profil_url ?? null;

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
    {{-- Kalau user udah upload foto --}}
    <img src="{{ $fotoUrl }}"
         alt="{{ $nama }}"
         title="{{ $nama }}"
         class="inline-block rounded-lg object-cover shrink-0 {{ $sizeClasses }}">
@else
    {{-- Default: sama kayak navbar (slate-900 + brand-300) --}}
    <div class="inline-flex items-center justify-center rounded-lg bg-slate-900 text-brand-300 font-semibold shrink-0 {{ $sizeClasses }}"
         title="{{ $nama }}">
        {{ $initials }}
    </div>
@endif