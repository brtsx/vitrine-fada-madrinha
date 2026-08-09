<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Painel' }} — {{ config('app.name') }}</title>

        <link rel="icon" href="{{ asset('brand/simbolo.png') }}" type="image/png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:500,600|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-brand-soft text-[#1C1214]">
        {{-- Aviso de offline (PRD §5.4, Fase 4) --}}
        <div
            x-data
            x-show="! $store.connectivity.online"
            x-cloak
            role="status"
            class="bg-amber-100 text-amber-950 border-b border-amber-200 text-sm font-medium text-center py-2.5 px-4"
        >
            Sem conexão com a internet. As alterações não serão salvas até a conexão voltar.
        </div>

        <div class="min-h-screen md:flex">
            <aside class="bg-white/95 backdrop-blur border-b md:border-b-0 md:border-r border-brand-line md:w-64 md:min-h-screen flex-shrink-0 md:flex md:flex-col">
                <div class="px-5 py-5 border-b border-brand-line">
                    <a href="{{ route('panel.home') }}" class="flex items-center gap-3 group ui-focus rounded-xl">
                        <img
                            src="{{ asset('brand/simbolo.png') }}"
                            alt=""
                            class="h-9 w-9 object-contain shrink-0 transition duration-180 group-hover:scale-105"
                        >
                        <div class="min-w-0">
                            <p class="font-display text-base font-semibold text-brand-ink truncate leading-tight">
                                {{ config('vitrine.establishment_name') }}
                            </p>
                            <p class="text-[11px] font-medium uppercase tracking-wider text-brand-mute mt-0.5">Painel</p>
                        </div>
                    </a>
                </div>

                <div class="relative md:contents">
                    <nav
                        class="p-3 flex flex-row md:flex-col gap-1 overflow-x-auto no-scrollbar snap-x snap-mandatory md:snap-none md:flex-1"
                        aria-label="Navegação do painel"
                    >
                        @auth
                            @if (auth()->user()->isAdmin())
                                <x-panel.nav-link :href="route('panel.products.index')" :active="request()->routeIs('panel.products.index')" icon="cube">
                                    Produtos
                                </x-panel.nav-link>
                            @endif

                            <x-panel.nav-link :href="route('panel.availability.index')" :active="request()->routeIs('panel.availability.index')" icon="bolt">
                                Disponibilidade
                            </x-panel.nav-link>

                            @if (auth()->user()->isAdmin())
                                <x-panel.nav-link :href="route('panel.categories.index')" :active="request()->routeIs('panel.categories.index')" icon="tag">
                                    Categorias
                                </x-panel.nav-link>

                                <x-panel.nav-link :href="route('panel.users.index')" :active="request()->routeIs('panel.users.index')" icon="users">
                                    Usuários
                                </x-panel.nav-link>

                                <x-panel.nav-link :href="route('panel.settings.edit')" :active="request()->routeIs('panel.settings.edit')" icon="cog">
                                    Configurações
                                </x-panel.nav-link>
                            @endif
                        @endauth
                    </nav>
                    <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-white to-transparent md:hidden" aria-hidden="true"></div>
                </div>

                @auth
                    <div class="mt-auto p-4 border-t border-brand-line hidden md:block">
                        <p class="text-sm font-semibold text-[#1C1214] truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-brand-mute truncate mt-0.5">{{ auth()->user()->role->label() }}</p>

                        <form method="POST" action="{{ route('logout') }}" class="mt-3">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-brand-ink hover:text-brand-red transition duration-180 ui-focus rounded-lg">
                                <x-ui.icon name="logout" class="h-4 w-4" />
                                Sair
                            </button>
                        </form>
                    </div>
                @endauth
            </aside>

            <div class="flex-1 flex flex-col min-w-0">
                <header class="bg-white/90 backdrop-blur border-b border-brand-line px-4 sm:px-6 py-3 flex items-center justify-between md:hidden sticky top-0 z-10">
                    <h1 class="font-display text-base font-semibold text-brand-ink truncate">{{ $title ?? '' }}</h1>

                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-sm font-medium text-brand-ink hover:text-brand-red transition duration-180 ui-focus rounded-lg">Sair</button>
                        </form>
                    @endauth
                </header>

                <main class="flex-1 p-4 sm:p-6 lg:p-8 animate-fade-in">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
