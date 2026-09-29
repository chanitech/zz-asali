@props(['title' => null, 'description' => null, 'image' => null, 'type' => 'website', 'noindex' => false])

@php
    $siteName = $site['name'];
    $pageTitle = $title ? $title.' · '.$siteName : trim($siteName.' · '.$site['tagline'], ' ·');
    $metaDescription = $description ?: $site['description'];
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url()->current() }}{{ app()->getLocale() !== \App\Support\Locale::default() ? '?lang='.app()->getLocale() : '' }}">
        @foreach (\App\Support\Locale::supported() as $code)
            <link rel="alternate" hreflang="{{ $code }}" href="{{ url()->current() }}?lang={{ $code }}">
        @endforeach
        <link rel="alternate" hreflang="x-default" href="{{ url()->current() }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'sw' ? 'sw_TZ' : 'en_GB' }}">
        @if ($noindex)
            <meta name="robots" content="noindex, nofollow">
        @endif
        <meta name="theme-color" content="#FFFFFF">
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:type" content="{{ $type }}">
        <meta property="og:title" content="{{ $title ?: $siteName }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:url" content="{{ url()->current() }}">
        @if ($image)
            <meta property="og:image" content="{{ $image }}">
        @endif
        <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        {{ $head ?? '' }}
    </head>
    <body class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only rounded-full bg-ink-900 px-4 py-2 text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100]">{{ __('Skip to content') }}</a>

        <div
            x-data="{ pct: 0 }"
            @scroll.window="pct = (document.documentElement.scrollHeight - window.innerHeight) > 0 ? (window.scrollY / (document.documentElement.scrollHeight - window.innerHeight)) * 100 : 0"
            class="fixed inset-x-0 top-0 z-[60] h-[3px] bg-gradient-to-r from-chili-600 via-honey-500 to-leaf-600 transition-[width] duration-100 ease-linear"
            :style="`width: ${pct}%`"
            aria-hidden="true"
        ></div>

        <x-shop.header />

        <main id="main" class="flex-1">
            @if (session('status') && ! request()->routeIs('account.*', 'profile.*'))
                <p class="mx-auto mt-6 max-w-7xl rounded-2xl bg-leaf-50 px-4 py-3 font-medium text-leaf-800 sm:mx-6 lg:mx-auto lg:px-8" role="status">{{ session('status') }}</p>
            @endif

            {{ $slot }}
        </main>

        <x-shop.footer />

        @livewireScriptConfig
        {{ $scripts ?? '' }}
    </body>
</html>
