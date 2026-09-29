@props(['title'])

@php
    $links = [
        [__('Overview'), route('dashboard'), 'dashboard', 'user'],
        [__('Orders'), route('account.orders.index'), 'account.orders.*', 'bag'],
        [__('Wishlist'), route('account.wishlist.index'), 'account.wishlist.*', 'heart'],
        [__('Addresses'), route('account.addresses.index'), 'account.addresses.*', 'pin'],
        [__('My reviews'), route('account.reviews.index'), 'account.reviews.*', 'chat'],
        [__('Profile'), route('profile.edit'), 'profile.*', 'user'],
    ];
@endphp

<x-shop-layout :title="$title" :noindex="true">
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <h1 class="text-4xl font-semibold sm:text-5xl">{{ $title }}</h1>

        @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated', 'verification-link-sent'], true))
            <p class="mt-6 rounded-2xl bg-leaf-50 px-4 py-3 font-medium text-leaf-800" role="status">{{ session('status') }}</p>
        @endif

        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-12">
            <nav aria-label="{{ __('Account') }}" class="min-w-0">
                <ul class="flex gap-1 overflow-x-auto pb-2 lg:flex-col lg:overflow-visible lg:pb-0">
                    @foreach ($links as [$label, $url, $pattern, $icon])
                        <li class="shrink-0">
                            <a href="{{ $url }}" @class(['flex min-h-11 items-center gap-3 rounded-full px-4 font-medium', 'bg-ink-900 text-white' => request()->routeIs($pattern), 'hover:bg-ink-100' => ! request()->routeIs($pattern)]) @if (request()->routeIs($pattern)) aria-current="page" @endif>
                                <x-ui.icon :name="$icon" class="h-5 w-5" /> {{ $label }}
                            </a>
                        </li>
                    @endforeach
                    <li class="shrink-0">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-full px-4 font-medium text-ink-700 hover:bg-ink-100">{{ __('Sign out') }}</button>
                        </form>
                    </li>
                </ul>
            </nav>

            <div class="min-w-0">{{ $slot }}</div>
        </div>
    </div>
</x-shop-layout>
