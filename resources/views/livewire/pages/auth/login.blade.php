<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('panel.home', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-7 text-center">
        <h1 class="font-display text-xl font-semibold text-brand-ink">Entrar no painel</h1>
        <p class="text-sm text-brand-mute mt-1">Painel administrativo</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form wire:submit="login" class="space-y-4">
        <div>
            <x-input-label for="email" value="E-mail" class="ui-label" />
            <x-text-input wire:model="form.email" id="email" class="mt-1.5" type="email" name="email" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Senha" class="ui-label" />
            <x-text-input wire:model="form.password" id="password" class="mt-1.5"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div class="block">
            <label for="remember" class="inline-flex items-center">
                <input wire:model="form.remember" id="remember" type="checkbox" class="rounded border-brand-line text-brand-red shadow-sm focus:ring-brand-red/40" name="remember">
                <span class="ms-2 text-sm text-brand-mute">Manter conectado</span>
            </label>
        </div>

        <div class="flex items-center justify-end pt-1">
            <x-primary-button class="w-full sm:w-auto" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="login">Entrar</span>
                <span wire:loading wire:target="login" class="inline-flex items-center gap-1.5">
                    <x-ui.icon name="spinner" class="h-4 w-4 animate-spin" />
                    Entrando…
                </span>
            </x-primary-button>
        </div>
    </form>
</div>
