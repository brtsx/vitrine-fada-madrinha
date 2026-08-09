<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        <link rel="icon" href="{{ asset('brand/simbolo.png') }}" type="image/png">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:500,600|plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-[#1C1214] antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-8 sm:pt-0 px-4 bg-brand-atmosphere">
            <div class="animate-soft-rise">
                <x-application-logo class="h-16 sm:h-20 w-auto" />
            </div>

            <div class="w-full sm:max-w-md mt-8 px-6 py-7 bg-white/95 backdrop-blur border border-brand-line shadow-soft overflow-hidden rounded-2xl animate-soft-rise">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
