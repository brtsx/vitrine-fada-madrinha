@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'ui-btn-primary',
        'secondary' => 'ui-btn-secondary',
        'danger' => 'ui-btn-danger',
        'ghost' => 'ui-btn-ghost',
    ];
    $sizes = [
        'sm' => 'ui-btn-sm',
        'md' => '',
    ];
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => trim(($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? ''))]) }}
>
    {{ $slot }}
</button>
