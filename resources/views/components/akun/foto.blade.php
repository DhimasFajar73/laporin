@props(['user'])
{{-- Foto profil, atau inisial bila belum ada. Ukuran dan warnanya dari kelas pemanggil. --}}
<span {{ $attributes }}>@if($user->foto_profil_url)<img src="{{ $user->foto_profil_url }}" alt="" data-inisial="{{ \App\Helpers\AvatarHelper::initials($user->nama_user) }}" onerror="this.replaceWith(this.dataset.inisial)">@else{{ \App\Helpers\AvatarHelper::initials($user->nama_user) }}@endif</span>
