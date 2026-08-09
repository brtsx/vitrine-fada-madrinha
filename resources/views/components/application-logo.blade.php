@props(['variant' => 'red'])

@php
    $src = $variant === 'bordo'
        ? asset('brand/logo-bordo.png')
        : asset('brand/logo.png');
@endphp

<img
    src="{{ $src }}"
    alt="{{ config('vitrine.establishment_name', 'Fada Madrinha') }}"
    {{ $attributes->merge(['class' => 'object-contain']) }}
>
