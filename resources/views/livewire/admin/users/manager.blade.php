<div>
    <x-ui.page-header
        title="Usuários"
        subtitle="Administradores têm acesso completo ao painel; Operadores acessam apenas a Disponibilidade."
    >
        <x-slot:actions>
            @unless ($showForm)
                <x-ui.button variant="primary" wire:click="create">
                    <x-ui.icon name="plus" class="h-4 w-4" />
                    Novo usuário
                </x-ui.button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @if ($showForm)
        <div class="ui-card p-5 sm:p-6 mb-6 animate-soft-rise">
            <h2 class="text-sm font-semibold text-[#1C1214] mb-5">
                {{ $editingId ? 'Editar usuário' : 'Novo usuário' }}
            </h2>

            <form wire:submit="save" class="space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="user-name" class="ui-label">Nome</label>
                        <input id="user-name" type="text" wire:model="name" maxlength="100" class="ui-input mt-1.5" autofocus>
                        @error('name')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="user-email" class="ui-label">E-mail</label>
                        <input id="user-email" type="email" wire:model="email" maxlength="255" class="ui-input mt-1.5">
                        @error('email')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="user-role" class="ui-label">Perfil</label>
                        <select id="user-role" wire:model="role" class="ui-input mt-1.5">
                            @foreach ($roles as $roleOption)
                                <option value="{{ $roleOption->value }}">{{ $roleOption->label() }}</option>
                            @endforeach
                        </select>
                        @error('role')
                            <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                @unless ($editingId)
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="user-password" class="ui-label">Senha</label>
                            <input id="user-password" type="password" wire:model="password" class="ui-input mt-1.5">
                            @error('password')
                                <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="user-password-confirmation" class="ui-label">Confirmar senha</label>
                            <input id="user-password-confirmation" type="password" wire:model="password_confirmation" class="ui-input mt-1.5">
                        </div>
                    </div>
                @endunless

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

    @if ($blockedActionMessage)
        <x-ui.alert tone="warning" class="mb-4">{{ $blockedActionMessage }}</x-ui.alert>
    @endif

    @if ($successMessage)
        <x-ui.alert tone="success" class="mb-4">{{ $successMessage }}</x-ui.alert>
    @endif

    @if ($users->isEmpty())
        <div class="ui-card px-6 py-12 text-center">
            <x-ui.icon name="users" class="mx-auto h-8 w-8 text-brand-mute/50 mb-3" />
            <p class="text-sm text-brand-mute mb-4">Nenhum usuário cadastrado ainda.</p>
            <x-ui.button variant="secondary" size="sm" wire:click="create">
                <x-ui.icon name="plus" class="h-4 w-4" />
                Criar primeiro usuário
            </x-ui.button>
        </div>
    @else
        <ul class="space-y-2.5">
            @foreach ($users as $u)
                <li wire:key="user-{{ $u->id }}" class="ui-card overflow-hidden transition duration-180 hover:shadow-lift">
                    <div class="flex flex-col gap-3 px-4 py-4">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-[#1C1214] truncate">
                                    {{ $u->name }}
                                    @if ($u->id === auth()->id())
                                        <span class="text-xs font-medium text-brand-mute">(você)</span>
                                    @endif
                                </p>
                                <p class="text-xs text-brand-mute truncate mt-0.5">{{ $u->email }}</p>
                                <div class="flex flex-wrap items-center gap-2 mt-2">
                                    <x-ui.badge tone="brand">{{ $u->role->label() }}</x-ui.badge>
                                    <x-ui.badge :tone="$u->is_active ? 'success' : 'muted'">
                                        {{ $u->is_active ? 'Ativo' : 'Desativado' }}
                                    </x-ui.badge>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
                                <x-ui.button size="sm" variant="secondary" wire:click="edit({{ $u->id }})">Editar</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" wire:click="toggleActive({{ $u->id }})">
                                    {{ $u->is_active ? 'Desativar' : 'Ativar' }}
                                </x-ui.button>
                                <x-ui.button
                                    size="sm"
                                    variant="danger"
                                    wire:click="delete({{ $u->id }})"
                                    wire:confirm="Tem certeza que deseja excluir o usuário &quot;{{ $u->name }}&quot;? Prefira &quot;Desativar&quot; sempre que possível."
                                >
                                    Excluir
                                </x-ui.button>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1 border-t border-brand-line/70 pt-3">
                            <x-ui.button size="sm" variant="ghost" wire:click="startPasswordReset({{ $u->id }})">
                                Redefinir senha
                            </x-ui.button>
                            @unless ($u->id === auth()->id())
                                <x-ui.button size="sm" variant="ghost" wire:click="revokeSessions({{ $u->id }})">
                                    Encerrar sessões
                                </x-ui.button>
                            @endunless
                        </div>
                    </div>

                    @if ($resettingPasswordId === $u->id)
                        <div class="border-t border-brand-line px-4 py-4 bg-brand-soft/60 animate-soft-rise">
                            <form wire:submit="resetPassword" class="flex flex-col sm:flex-row gap-3 sm:items-start">
                                <div class="flex-1">
                                    <label for="new-password-{{ $u->id }}" class="sr-only">Nova senha</label>
                                    <input
                                        id="new-password-{{ $u->id }}"
                                        type="password"
                                        wire:model="newPassword"
                                        placeholder="Nova senha"
                                        class="ui-input"
                                        autofocus
                                    >
                                    @error('password')
                                        <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div class="flex-1">
                                    <label for="new-password-confirmation-{{ $u->id }}" class="sr-only">Confirmar nova senha</label>
                                    <input
                                        id="new-password-confirmation-{{ $u->id }}"
                                        type="password"
                                        wire:model="newPassword_confirmation"
                                        placeholder="Confirmar nova senha"
                                        class="ui-input"
                                    >
                                </div>

                                <div class="flex gap-2">
                                    <x-ui.button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="resetPassword">
                                        <span wire:loading.remove wire:target="resetPassword">Redefinir</span>
                                        <span wire:loading wire:target="resetPassword" class="inline-flex items-center gap-1.5">
                                            <x-ui.icon name="spinner" class="h-4 w-4 animate-spin" />
                                            Salvando…
                                        </span>
                                    </x-ui.button>
                                    <x-ui.button type="button" variant="secondary" wire:click="cancelPasswordReset" wire:loading.attr="disabled" wire:target="resetPassword">Cancelar</x-ui.button>
                                </div>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
