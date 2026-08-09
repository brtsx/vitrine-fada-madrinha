@props(['href', 'active' => false, 'icon' => null])

<a
    href="{{ $href }}"
    {{ $attributes->merge([
        'class' => 'group snap-start whitespace-nowrap inline-flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-sm font-medium transition duration-180 ui-focus '
            . ($active
                ? 'bg-brand-ink text-white shadow-soft'
                : 'text-brand-mute hover:bg-brand-soft hover:text-brand-ink'),
    ]) }}
>
    @if ($icon)
        <x-ui.icon :name="$icon" class="h-4.5 w-4.5 h-[18px] w-[18px] shrink-0 {{ $active ? 'opacity-100' : 'opacity-70 group-hover:opacity-100' }}" />
    @endif
    <span>{{ $slot }}</span>
</a>
