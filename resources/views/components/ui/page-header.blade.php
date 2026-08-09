@props(['title', 'subtitle' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 sm:gap-4 mb-6 md:mb-8']) }}>
    <div class="min-w-0">
        {{-- No mobile o título fica na barra sticky do layout (único h1); no desktop, aqui. --}}
        <h1 class="hidden md:block font-display text-2xl font-semibold tracking-tight text-brand-ink">{{ $title }}</h1>
        @if ($subtitle)
            <p @class([
                'text-sm text-brand-mute leading-relaxed',
                'md:mt-1.5' => true,
            ])>{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
