@php
    $links = array_filter([
        'Our story' => route('pages.show', 'about-us'),
        'Apiaries' => Route::has('apiaries.index') ? route('apiaries.index') : null,
        'Blog' => Route::has('blog.index') ? route('blog.index') : null,
        'Wholesale' => Route::has('wholesale.create') ? route('wholesale.create') : null,
        'Contact' => Route::has('contact.create') ? route('contact.create') : null,
    ]);
@endphp

<header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-ink-100 bg-white">
    @if ($site['announcement'])
        <div class="bg-ink-800 px-4 py-2 text-center text-sm text-white">{{ $site['announcement'] }}</div>
    @endif

    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-2 gap-y-3 px-4 py-3 sm:gap-x-3 sm:px-6 lg:px-8">
        <button type="button" class="-ml-2 inline-flex h-11 w-11 items-center justify-center rounded-full hover:bg-ink-100 lg:hidden"
                @click="menu = ! menu" :aria-expanded="menu" aria-controls="mobile-menu" aria-label="Menu">
            <x-ui.icon name="menu" class="h-6 w-6" x-show="! menu" />
            <x-ui.icon name="close" class="h-6 w-6" x-show="menu" x-cloak />
        </button>

        <a href="{{ route('home') }}" class="shrink-0" aria-label="{{ $site['name'] }} home">
            <x-shop.logo :name="$site['name']" />
        </a>

        <nav class="ml-8 hidden items-center gap-1 lg:flex" aria-label="Main">
            <a href="{{ route('home') }}" @class(['rounded-full px-4 py-2 font-medium hover:bg-ink-100', 'bg-ink-900 text-white hover:bg-ink-900' => request()->routeIs('home')]) @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('shop.index') }}" class="rounded-full px-4 py-2 font-medium hover:bg-ink-100">Shop</a>

            <div x-data="{ open: false }" class="relative" @keydown.escape="open = false" @click.outside="open = false">
                <button type="button" class="inline-flex items-center gap-1 rounded-full px-4 py-2 font-medium hover:bg-ink-100"
                        @click="open = ! open" :aria-expanded="open" aria-haspopup="true">
                    Categories <x-ui.icon name="chevron-down" class="h-4 w-4" />
                </button>
                <div x-show="open" x-cloak x-transition.opacity class="absolute left-0 top-full z-50 mt-2 w-72 rounded-2xl bg-white p-2 shadow-lift ring-1 ring-ink-100">
                    @foreach ($navCategories as $category)
                        <a href="{{ route('categories.show', $category['slug']) }}" class="block rounded-xl px-4 py-2.5 hover:bg-honey-50">{{ $category['name'] }}</a>
                    @endforeach
                </div>
            </div>

            @foreach ($links as $label => $url)
                <a href="{{ $url }}" class="rounded-full px-4 py-2 font-medium hover:bg-ink-100">{{ $label }}</a>
            @endforeach
        </nav>

        {{-- One search box: full-width second row on phones, inline from md up. --}}
        <div class="order-last w-full md:order-none md:ml-auto md:w-72 xl:w-96">
            <livewire:search-box />
        </div>

        <div class="ml-auto flex items-center gap-1 sm:gap-2 md:ml-0">
            @auth
                @if (auth()->user()->canAccessPanel(\Filament\Facades\Filament::getPanel('admin')))
                    <a href="{{ \Filament\Facades\Filament::getPanel('admin')->getUrl() }}" class="hidden rounded-full px-3 py-2 text-sm font-semibold text-honey-800 hover:bg-ink-100 sm:inline-flex">Admin</a>
                @endif
                <a href="{{ route('dashboard') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full hover:bg-ink-100" aria-label="My account">
                    <x-ui.icon name="user" class="h-6 w-6" />
                </a>
            @else
                <a href="{{ route('login') }}" class="inline-flex h-11 items-center gap-2 rounded-full px-3 hover:bg-ink-100" aria-label="Sign in">
                    <x-ui.icon name="user" class="h-6 w-6" />
                    <span class="hidden text-sm font-medium sm:inline">Sign in</span>
                </a>
            @endauth

            <livewire:mini-cart />
        </div>
    </div>

    <nav id="mobile-menu" x-show="menu" x-cloak x-transition.opacity class="border-t border-ink-100 bg-white px-4 py-4 lg:hidden" aria-label="Mobile">
        <ul class="space-y-1">
            <li><a href="{{ route('home') }}" class="block rounded-xl px-3 py-3 text-lg font-medium hover:bg-ink-100">Home</a></li>
            <li><a href="{{ route('shop.index') }}" class="block rounded-xl px-3 py-3 text-lg font-medium hover:bg-ink-100">All products</a></li>
            @foreach ($navCategories as $category)
                <li><a href="{{ route('categories.show', $category['slug']) }}" class="block rounded-xl px-3 py-3 hover:bg-ink-100">{{ $category['name'] }}</a></li>
            @endforeach
            <li class="my-2 border-t border-ink-100"></li>
            @foreach ($links as $label => $url)
                <li><a href="{{ $url }}" class="block rounded-xl px-3 py-3 font-medium hover:bg-ink-100">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
</header>
