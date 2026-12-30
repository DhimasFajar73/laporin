@props(['name', 'weight' => 'regular'])
<svg {{ $attributes->class('ph') }} viewBox="0 0 256 256" fill="currentColor" aria-hidden="true">{!! \App\Support\Phosphor::body($name, $weight) !!}</svg>
