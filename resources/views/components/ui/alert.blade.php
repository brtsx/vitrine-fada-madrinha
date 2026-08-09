@props(['tone' => 'info', 'role' => null])

@php
    $tones = [
        'info' => 'bg-brand-soft border-brand-line text-[#1C1214]',
        'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
        'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
        'danger' => 'bg-red-50 border-red-200 text-red-800',
    ];

    $resolvedRole = $role ?? (in_array($tone, ['warning', 'danger'], true) ? 'alert' : 'status');
@endphp

<div {{ $attributes->merge(['class' => 'rounded-xl border px-4 py-3 text-sm animate-soft-rise '.($tones[$tone] ?? $tones['info']), 'role' => $resolvedRole]) }}>
    {{ $slot }}
</div>
