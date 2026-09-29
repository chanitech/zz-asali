<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body>
        <div class="relative min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-mist bg-honeycomb">
            <x-shop.language-switch class="absolute right-4 top-4" />

            <div>
                <a href="{{ route('home') }}" aria-label="{{ __(':name home', ['name' => config('app.name')]) }}">
                    <x-application-logo class="h-16 w-16" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white shadow-card overflow-hidden sm:rounded-3xl">
                {{ $slot }}
            </div>
        </div>
        @livewireScriptConfig
    </body>
</html>
