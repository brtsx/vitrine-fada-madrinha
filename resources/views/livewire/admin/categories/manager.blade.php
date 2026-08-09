<div>
    <x-ui.page-header
        title="Categorias"
        subtitle="Arraste para reordenar. A ordem aqui definida é a mesma exibida na vitrine."
    >
        <x-slot:actions>
            @unless ($showForm)
                <x-ui.button variant="primary" wire:click="create">
                    <x-ui.icon name="plus" class="h-4 w-4" />
                    Nova categoria
                </x-ui.button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @if ($showForm)
        <div class="ui-card p-5 sm:p-6 mb-6 animate-soft-rise">
            <h2 class="text-sm font-semibold text-[#1C1214] mb-5">
                {{ $editingId ? 'Editar categoria' : 'Nova categoria' }}
            </h2>

            <form wire:submit="save" class="flex flex-col sm:flex-row gap-3 sm:items-start">
                <div class="flex-1">
                    <label for="category-name" class="sr-only">Nome</label>
                    <input
                        id="category-name"
                        type="text"
                        wire:model="name"
                        maxlength="60"
                        placeholder="Ex.: Bolos"
                        class="ui-input"
                        autofocus
                    >
                    @error('name')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex gap-2">
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Salvar</span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="spinner" class="h-4 w-4 animate-spin" />
                            Salvando…
                        </span>
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" wire:click="cancel" wire:loading.attr="disabled" wire:target="save">Cancelar</x-ui.button>
                </div>
            </form>
        </div>
    @endif

    @if ($blockedDeleteMessage)
        <x-ui.alert tone="warning" class="mb-4">{{ $blockedDeleteMessage }}</x-ui.alert>
    @endif

    @if ($categories->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="tag" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute mb-4">Nenhuma categoria cadastrada ainda.</p>
            <x-ui.button variant="secondary" size="sm" wire:click="create">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Criar primeira categoria
            </x-ui.button>
        </div>
    @else
        <ul x-sort="(item, position) => $wire.reorder(item, position)" class="space-y-2.5">
            @foreach ($categories as $category)
                <li
                    wire:key="category-{{ $category->id }}"
                    x-sort:item="{{ $category->id }}"
                    class="ui-card flex flex-col gap-3 px-4 py-3.5 transition duration-180 hover:shadow-lift sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <span
                            x-sort:handle
                            class="cursor-grab text-brand-mute select-none hover:text-brand-ink transition"
                            role="button"
                            tabindex="0"
                            aria-label="Arrastar para reordenar"
                            title="Arrastar para reordenar"
                        >
                            <x-ui.icon name="arrows-up-down" class="h-4 w-4" />
                        </span>

                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-[#1C1214] truncate">{{ $category->name }}</p>
                            <p class="text-xs text-brand-mute mt-0.5">
                                {{ $category->products_count }} {{ $category->products_count === 1 ? 'produto' : 'produtos' }}
                                @unless ($category->is_visible)
                                    <span class="text-amber-700">· oculta</span>
                                @endunless
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 sm:flex-shrink-0" x-sort:ignore>
                        <x-ui.button size="sm" variant="secondary" wire:click="toggleVisibility({{ $category->id }})">
                            {{ $category->is_visible ? 'Ocultar' : 'Exibir' }}
                        </x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $category->id }})">Editar</x-ui.button>
                        <x-ui.button
                            size="sm"
                            variant="danger"
                            wire:click="delete({{ $category->id }})"
                            wire:confirm="Tem certeza que deseja excluir a categoria &quot;{{ $category->name }}&quot;?"
                        >
                            Excluir
                        </x-ui.button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</div>
