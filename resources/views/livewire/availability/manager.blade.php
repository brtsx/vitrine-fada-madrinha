<div>
    <x-ui.page-header
        title="Disponibilidade"
        subtitle="Toque em um produto para marcar como disponível ou esgotado."
    />

    <div class="mb-6 relative max-w-sm">
        <x-ui.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-brand-mute" />
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Buscar por nome…"
            aria-label="Buscar produtos"
            class="ui-input pl-10"
        >
    </div>

    @if ($categories->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="bolt" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute">Nenhuma categoria cadastrada.</p>
        </div>
    @endif

    @foreach ($categories as $category)
        @php($categoryProducts = $productsByCategory->get($category->id, collect()))

        @continue($categoryProducts->isEmpty())

        <section class="mb-10">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-brand-mute mb-3">{{ $category->name }}</h2>

            <ul class="space-y-2.5">
                @foreach ($categoryProducts as $product)
                    <li wire:key="availability-{{ $product->id }}">
                        <button
                            type="button"
                            wire:click="toggle({{ $product->id }})"
                            wire:loading.attr="disabled"
                            wire:target="toggle({{ $product->id }})"
                            class="w-full flex items-center gap-3.5 ui-card px-4 py-3.5 text-left transition duration-180 hover:shadow-lift hover:border-brand-rose/60 active:scale-[0.995] disabled:opacity-60 ui-focus"
                        >
                            @if ($product->photo_path)
                                <img
                                    src="{{ Illuminate\Support\Facades\Storage::url($product->photo_path) }}"
                                    alt="{{ $product->name }}"
                                    class="h-14 w-14 rounded-xl object-cover border border-brand-line flex-shrink-0 transition duration-180 {{ $product->is_available ? '' : 'grayscale opacity-60' }}"
                                >
                            @else
                                <div class="ui-thumb-placeholder" aria-hidden="true">
                                    <x-ui.icon name="photo" class="h-5 w-5 text-brand-mute/50" />
                                </div>
                            @endif

                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-[#1C1214] truncate">{{ $product->name }}</p>

                                @if ($errorProductId === $product->id)
                                    <p class="text-xs text-red-600 mt-1">{{ $errorMessage }}</p>
                                @endif
                            </div>

                            <span
                                wire:loading.remove
                                wire:target="toggle({{ $product->id }})"
                                class="flex-shrink-0 ui-badge transition duration-180 {{ $product->is_available ? 'bg-emerald-100 text-emerald-800' : 'bg-brand-soft text-brand-mute' }}"
                            >
                                {{ $product->is_available ? 'Disponível' : 'Esgotado' }}
                            </span>

                            <span
                                wire:loading
                                wire:target="toggle({{ $product->id }})"
                                class="flex-shrink-0 inline-flex items-center gap-1.5 text-xs font-medium text-brand-mute"
                            >
                                <x-ui.icon name="spinner" class="h-4 w-4 animate-spin" />
                                Atualizando…
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    @if ($categories->isNotEmpty() && $productsByCategory->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="search" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute">Nenhum produto encontrado.</p>
        </div>
    @endif
</div>
