<div>
    <x-ui.page-header
        title="Produtos"
        subtitle="Arraste para reordenar dentro de cada categoria."
    >
        <x-slot:actions>
            @unless ($showForm)
                <x-ui.button variant="primary" wire:click="create">
                    <x-ui.icon name="plus" class="h-4 w-4" />
                    Novo produto
                </x-ui.button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @if ($showForm)
        <div class="ui-card p-5 sm:p-6 mb-6 animate-soft-rise">
            <h2 class="text-sm font-semibold text-[#1C1214] mb-5">
                {{ $editingId ? 'Editar produto' : 'Novo produto' }}
            </h2>

            <form wire:submit="save" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="product-name" class="ui-label">Nome</label>
                        <input
                            id="product-name"
                            type="text"
                            wire:model="name"
                            maxlength="100"
                            placeholder="Ex.: Bolo de chocolate"
                            class="ui-input mt-1.5"
                        >
                        @error('name')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="product-description" class="ui-label">Descrição <span class="font-normal text-brand-mute">(opcional)</span></label>
                        <textarea
                            id="product-description"
                            wire:model="description"
                            maxlength="500"
                            rows="3"
                            placeholder="Ex.: Massa fofinha com cobertura de ganache"
                            class="ui-input mt-1.5"
                        ></textarea>
                        @error('description')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="product-price" class="ui-label">Preço</label>
                        <input
                            id="product-price"
                            type="text"
                            inputmode="numeric"
                            wire:model="price"
                            x-data
                            x-mask:dynamic="moneyMask($input)"
                            class="ui-input mt-1.5"
                        >
                        @error('price')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="product-category" class="ui-label">Categoria</label>
                        <select id="product-category" wire:model="category_id" class="ui-input mt-1.5">
                            <option value="">Selecione…</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                        @error('category_id')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div
                        x-data="{ previewUrl: null }"
                        x-on:livewire-upload-error="previewUrl = null"
                    >
                        <label for="product-photo" class="ui-label">Foto</label>
                        <input
                            id="product-photo"
                            type="file"
                            wire:model="photo"
                            accept="image/jpeg,image/png,image/webp"
                            class="ui-file"
                            x-on:change="
                                if (previewUrl) { URL.revokeObjectURL(previewUrl) }
                                previewUrl = $event.target.files[0]
                                    ? URL.createObjectURL($event.target.files[0])
                                    : null
                            "
                        >
                        <p class="mt-1.5 text-xs text-brand-mute">JPG, PNG ou WEBP · máx. 50&nbsp;MB</p>

                        <div wire:loading wire:target="photo" class="mt-2 inline-flex items-center gap-1.5 text-xs text-brand-mute">
                            <x-ui.icon name="spinner" class="h-3.5 w-3.5 animate-spin" />
                            Enviando foto…
                        </div>

                        {{-- Prévia local via blob URL: evita temporaryUrl() assinado, que
                             quebrava quando APP_URL ≠ domínio acessado no painel. --}}
                        <template x-if="previewUrl">
                            <img :src="previewUrl" alt="Pré-visualização" class="mt-3 h-20 w-20 rounded-xl object-cover border border-brand-line">
                        </template>
                        <div x-show="!previewUrl">
                            @if ($existingPhotoPath)
                                <img src="{{ Illuminate\Support\Facades\Storage::url($existingPhotoPath) }}" alt="Foto atual" class="mt-3 h-20 w-20 rounded-xl object-cover border border-brand-line">
                            @endif
                        </div>

                        @error('photo')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex gap-2 pt-1">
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

    <div class="mb-6 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1 sm:max-w-xs">
            <x-ui.icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-brand-mute" />
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Buscar por nome…"
                aria-label="Buscar produtos"
                class="ui-input pl-10"
            >
        </div>

        <select wire:model.live="categoryFilter" aria-label="Filtrar por categoria" class="ui-input sm:max-w-xs">
            <option value="">Todas as categorias</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </select>
    </div>

    @if ($categories->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="tag" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute mb-4">Cadastre uma categoria antes de adicionar produtos.</p>
            <a href="{{ route('panel.categories.index') }}" class="ui-btn-secondary ui-btn-sm inline-flex">
                Ir para Categorias
            </a>
        </div>
    @endif

    @php($visibleSections = 0)

    @foreach ($categories as $category)
        @continue($categoryFilter !== '' && (int) $categoryFilter !== $category->id)

        @php($categoryProducts = $productsByCategory->get($category->id, collect()))

        @continue($search !== '' && $categoryProducts->isEmpty())

        @php($visibleSections++)

        <section class="mb-10">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-brand-mute mb-3">{{ $category->name }}</h2>

            @if ($categoryProducts->isEmpty())
                <p class="text-sm text-brand-mute/80 italic">Nenhum produto nesta categoria.</p>
            @else
                <ul x-sort="(item, position) => $wire.reorder(item, position, {{ $category->id }})" class="space-y-2.5">
                    @foreach ($categoryProducts as $product)
                        <li
                            wire:key="product-{{ $product->id }}"
                            x-sort:item="{{ $product->id }}"
                            class="ui-card flex flex-col gap-3 px-4 py-3.5 transition duration-180 hover:shadow-lift sm:flex-row sm:items-center sm:justify-between {{ $product->is_active ? '' : 'opacity-60' }}"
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

                                @if ($product->photo_path)
                                    <img src="{{ Illuminate\Support\Facades\Storage::url($product->photo_path) }}" alt="{{ $product->name }}" class="h-14 w-14 rounded-xl object-cover border border-brand-line flex-shrink-0">
                                @else
                                    <div class="ui-thumb-placeholder" aria-hidden="true">
                                        <x-ui.icon name="photo" class="h-5 w-5 text-brand-mute/50" />
                                    </div>
                                @endif

                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[#1C1214] truncate">{{ $product->name }}</p>
                                    <p class="text-sm font-semibold text-brand-red mt-0.5">
                                        {{ \App\Services\BrlPriceFormatter::format((string) $product->price) }}
                                        @unless ($product->is_active)
                                            <span class="text-xs font-medium text-brand-mute">· desativado</span>
                                        @endunless
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 sm:flex-shrink-0" x-sort:ignore>
                                <x-ui.button size="sm" variant="secondary" wire:click="toggleActive({{ $product->id }})">
                                    {{ $product->is_active ? 'Desativar' : 'Ativar' }}
                                </x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $product->id }})">Editar</x-ui.button>
                                <x-ui.button
                                    size="sm"
                                    variant="danger"
                                    wire:click="delete({{ $product->id }})"
                                    wire:confirm="Tem certeza que deseja excluir &quot;{{ $product->name }}&quot;?"
                                >
                                    Excluir
                                </x-ui.button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endforeach

    @if ($categories->isNotEmpty() && $visibleSections === 0)
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="search" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute">Nenhum produto encontrado para esta busca.</p>
        </div>
    @endif
</div>
