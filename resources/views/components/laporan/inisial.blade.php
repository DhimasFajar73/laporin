@props(['nama'])
<span {{ $attributes->class('l-av') }} aria-hidden="true">{{ \App\Helpers\AvatarHelper::initials($nama ?: '?') }}</span>
