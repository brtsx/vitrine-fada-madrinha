<!DOCTYPE html>
<html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('vitrine.establishment_name') }} — Vitrine</title>

        <link rel="icon" href="{{ asset('brand/simbolo.png') }}" type="image/png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=montserrat:600,700|plus-jakarta-sans:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans antialiased bg-brand-atmosphere text-[#1C1214]">
        <div class="min-h-screen flex items-center justify-center px-6 text-center">
            <div class="ui-card max-w-sm w-full px-6 py-10 animate-soft-rise">
                <img src="{{ asset('brand/simbolo.png') }}" alt="" class="h-12 w-12 object-contain mx-auto mb-4">
                <h1 class="font-montserrat text-xl font-semibold text-brand-ink">
                    {{ config('vitrine.establishment_name') }}
                </h1>
                <p class="text-brand-mute mt-3 leading-relaxed">
                    Não foi possível carregar a vitrine agora. Tente novamente em alguns instantes.
                </p>
                <a href="{{ url()->current() }}" class="ui-btn-primary mt-6 inline-flex">
                    Tentar novamente
                </a>
            </div>
        </div>
    </body>
</html>
