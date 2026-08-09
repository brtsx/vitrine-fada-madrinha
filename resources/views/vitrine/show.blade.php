<!DOCTYPE html>
<html lang="pt-BR" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="description" content="Cardápio digital — {{ $settings->establishment_name }}">
        <title>{{ $settings->establishment_name }} — Vitrine</title>

        <link rel="icon" href="{{ asset('brand/simbolo.png') }}" type="image/png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/vitrine.js'])
    </head>
    <body class="font-sans antialiased bg-brand-mist text-[#1C1214]">

        @if ($settings->cover_photo_path)
            <div class="relative h-48 sm:h-64 w-full overflow-hidden bg-brand-soft">
                <img
                    src="{{ Illuminate\Support\Facades\Storage::url($settings->cover_photo_path) }}"
                    alt=""
                    width="1600"
                    height="600"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-cover"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-brand-ink/60 via-brand-ink/20 to-transparent"></div>
            </div>
        @else
            <div class="h-36 sm:h-44 w-full bg-brand-atmosphere border-b border-brand-line/60"></div>
        @endif

        <header class="sticky top-0 z-20 bg-white/95 backdrop-blur-md border-b border-brand-line shadow-soft pt-[env(safe-area-inset-top)]">
            <div class="flex items-center gap-3 px-4 py-3.5 max-w-3xl mx-auto">
                @if ($settings->logo_path)
                    <img
                        src="{{ Illuminate\Support\Facades\Storage::url($settings->logo_path) }}"
                        alt="{{ $settings->establishment_name }}"
                        width="44"
                        height="44"
                        decoding="async"
                        class="h-11 w-11 rounded-2xl object-contain border border-brand-line bg-white flex-shrink-0 shadow-soft"
                    >
                @else
                    <img
                        src="{{ asset('brand/simbolo.png') }}"
                        alt="{{ $settings->establishment_name }}"
                        width="44"
                        height="44"
                        class="h-11 w-11 object-contain flex-shrink-0"
                    >
                @endif

                <h1 class="font-montserrat text-lg sm:text-xl font-semibold text-brand-ink truncate tracking-tight">
                    {{ $settings->establishment_name }}
                </h1>
            </div>

            @if ($categories->isNotEmpty())
                <nav class="no-scrollbar flex gap-2 overflow-x-auto px-4 pb-3.5 max-w-3xl mx-auto" aria-label="Categorias">
                    @foreach ($categories as $category)
                        <a
                            href="#category-{{ $category->id }}"
                            data-category-tab="{{ $category->id }}"
                            class="category-tab category-tab-idle"
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </nav>
            @endif
        </header>

        <main class="max-w-3xl mx-auto px-4 pb-20">
            @if ($settings->welcome_message)
                <p class="text-sm sm:text-base text-[#4A3A3E] text-center mt-5 mb-2 leading-relaxed max-w-lg mx-auto">
                    {{ $settings->welcome_message }}
                </p>
            @endif

            @if ($categories->isEmpty())
                <div class="flex flex-col items-center text-center py-20 px-4">
                    <div class="ui-card max-w-sm w-full px-6 py-10 animate-soft-rise">
                        <img src="{{ asset('brand/simbolo-bordo.png') }}" alt="" class="h-14 w-14 object-contain opacity-80 mb-4 mx-auto">
                        <h2 class="font-montserrat text-lg font-semibold text-brand-ink">
                            {{ $settings->establishment_name }}
                        </h2>
                        <p class="text-brand-mute mt-3 max-w-sm leading-relaxed mx-auto">
                            Nossa vitrine está sendo atualizada no momento. Em instantes teremos produtos disponíveis.
                        </p>
                    </div>
                </div>
            @else
                @foreach ($categories as $category)
                    <section
                        id="category-{{ $category->id }}"
                        data-category-section="{{ $category->id }}"
                        @class([
                            'scroll-mt-40 pb-2',
                            'pt-4' => $loop->first && filled($settings->welcome_message),
                            'pt-6' => ! ($loop->first && filled($settings->welcome_message)),
                        ])
                    >
                        <h2 class="font-montserrat text-xl font-bold text-brand-ink mb-4 tracking-tight">
                            {{ $category->name }}
                        </h2>

                        <div class="space-y-3">
                            @foreach ($category->products as $product)
                                @include('vitrine.partials.product-card', ['product' => $product])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </main>
    </body>
</html>
