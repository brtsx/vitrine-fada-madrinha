<div>
    <x-ui.page-header
        title="Configurações da vitrine"
        subtitle="Logo, foto de capa e mensagem de boas-vindas exibidas na vitrine pública."
    />

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="ui-card p-5 sm:p-6">
            @if ($saved)
                <x-ui.alert tone="success" class="mb-5">Configurações salvas com sucesso.</x-ui.alert>
            @endif

            <form wire:submit="save" class="space-y-5">
                <div>
                    <label for="establishment-name" class="ui-label">Nome do estabelecimento</label>
                    <input
                        id="establishment-name"
                        type="text"
                        wire:model.live="establishment_name"
                        maxlength="60"
                        class="ui-input mt-1.5"
                    >
                    @error('establishment_name')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="welcome-message" class="ui-label">Mensagem de boas-vindas</label>
                    <textarea
                        id="welcome-message"
                        wire:model.live="welcome_message"
                        maxlength="150"
                        rows="3"
                        placeholder="Ex.: Confira o que está fresquinho no balcão hoje!"
                        class="ui-input mt-1.5"
                    ></textarea>
                    <p class="mt-1.5 text-xs text-brand-mute">{{ strlen($welcome_message) }}/150 caracteres · opcional</p>
                    @error('welcome_message')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="logo" class="ui-label">Logo</label>
                    <input
                        id="logo"
                        type="file"
                        wire:model.live="logo"
                        accept="image/jpeg,image/png,image/webp"
                        class="ui-file"
                    >
                    <p class="mt-1.5 text-xs text-brand-mute">JPG, PNG ou WEBP · máx. 5&nbsp;MB</p>
                    <div wire:loading wire:target="logo" class="mt-2 inline-flex items-center gap-1.5 text-xs text-brand-mute">
                        <x-ui.icon name="spinner" class="h-3.5 w-3.5 animate-spin" />
                        Enviando logo…
                    </div>
                    @error('logo')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="cover-photo" class="ui-label">Foto de capa (opcional)</label>
                    <input
                        id="cover-photo"
                        type="file"
                        wire:model.live="cover_photo"
                        accept="image/jpeg,image/png,image/webp"
                        class="ui-file"
                    >
                    <p class="mt-1.5 text-xs text-brand-mute">JPG, PNG ou WEBP · máx. 5&nbsp;MB</p>
                    <div wire:loading wire:target="cover_photo" class="mt-2 inline-flex items-center gap-1.5 text-xs text-brand-mute">
                        <x-ui.icon name="spinner" class="h-3.5 w-3.5 animate-spin" />
                        Enviando foto de capa…
                    </div>
                    @error('cover_photo')
                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">Salvar</span>
                        <span wire:loading wire:target="save" class="inline-flex items-center gap-1.5">
                            <x-ui.icon name="spinner" class="h-4 w-4 animate-spin" />
                            Salvando…
                        </span>
                    </x-ui.button>
                </div>
            </form>
        </div>

        {{-- Pré-visualização em tempo real (PRD §10) --}}
        <div class="ui-card overflow-hidden">
            <p class="px-5 pt-5 text-[11px] font-semibold uppercase tracking-wider text-brand-mute">Pré-visualização</p>

            <div class="relative mt-3 h-36 sm:h-44 bg-brand-soft">
                @if ($cover_photo)
                    <div class="flex h-full items-center justify-center text-sm text-gray-500">
    Imagem carregada.
</div>
                @elseif ($existingCoverPhotoPath)
                    <img src="{{ Illuminate\Support\Facades\Storage::url($existingCoverPhotoPath) }}" alt="Foto de capa atual" class="h-full w-full object-cover">
                @else
                    <div class="absolute inset-0 bg-gradient-to-br from-brand-rose/40 via-brand-soft to-brand-gold/20"></div>
                @endif
                <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/35 to-transparent"></div>
            </div>

            <div class="px-5 py-5 flex items-center gap-4">
                <div class="h-16 w-16 rounded-2xl bg-white border border-brand-line shadow-soft flex-shrink-0 overflow-hidden flex items-center justify-center">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="Pré-visualização da logo" class="h-full w-full object-contain p-1">
                    @elseif ($existingLogoPath)
                        <img src="{{ Illuminate\Support\Facades\Storage::url($existingLogoPath) }}" alt="Logo atual" class="h-full w-full object-contain p-1">
                    @else
                        <img src="{{ asset('brand/simbolo.png') }}" alt="" class="h-10 w-10 object-contain">
                    @endif
                </div>

                <div class="min-w-0">
                    <p class="font-display text-lg font-semibold text-brand-ink truncate">
                        {{ $establishment_name !== '' ? $establishment_name : 'Nome do estabelecimento' }}
                    </p>
                    <p class="text-sm text-brand-mute mt-0.5 leading-relaxed">
                        {{ $welcome_message !== '' ? $welcome_message : 'Mensagem de boas-vindas (opcional)' }}
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
