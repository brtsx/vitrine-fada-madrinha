@props(['tone' => 'neutral'])

@php
    $tones = [
        'neutral' => 'bg-brand-soft text-brand-mute',
        'success' => 'bg-emerald-100 text-emerald-800',
        'warning' => 'bg-amber-100 text-amber-900',
        'danger' => 'bg-red-100 text-red-800',
        'brand' => 'bg-brand-inksoft text-brand-ink',
        'muted' => 'bg-brand-soft text-brand-mute',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'ui-badge '.($tones[$tone] ?? $tones['neutral'])]) }}>
    {{ $slot }}
</span>
