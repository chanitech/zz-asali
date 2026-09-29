@php
    $company = array_filter([
        __('Our story') => route('pages.show', 'about-us'),
        __('Our apiaries') => Route::has('apiaries.index') ? route('apiaries.index') : null,
        __('Blog') => Route::has('blog.index') ? route('blog.index') : null,
        __('Wholesale') => Route::has('wholesale.create') ? route('wholesale.create') : null,
    ]);

    $help = array_filter([
        __('FAQ') => Route::has('faq.index') ? route('faq.index') : null,
        __('Contact us') => Route::has('contact.create') ? route('contact.create') : null,
        __('Shipping & returns') => route('pages.show', 'shipping-returns'),
        __('Privacy policy') => route('pages.show', 'privacy-policy'),
        __('Terms & conditions') => route('pages.show', 'terms-and-conditions'),
    ]);
@endphp

<footer class="mt-20 bg-ink-900 text-white">
    <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
        <div class="grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <x-shop.logo :name="$site['name']" :url="$site['logoUrl']" class="text-white" />
                <p class="mt-4 max-w-sm text-white/80">{{ $site['description'] }}</p>

                @if ($site['social'])
                    <ul class="mt-5 flex flex-wrap gap-2">
                        @foreach ($site['social'] as $label => $url)
                            <li><a href="{{ $url }}" rel="noopener" target="_blank" class="inline-flex min-h-10 items-center rounded-full px-4 text-sm ring-1 ring-white/30 hover:bg-white/10">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <nav class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-8" aria-label="{{ __('Footer') }}">
                <div>
                    <h2 class="font-sans text-sm font-semibold uppercase tracking-widest text-honey-300">{{ __('Shop') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @foreach ($navCategories as $category)
                            <li><a href="{{ route('categories.show', $category['slug']) }}" class="text-white/85 hover:text-honey-300">{{ $category['name'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <h2 class="font-sans text-sm font-semibold uppercase tracking-widest text-honey-300">{{ __('Company') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @foreach ($company as $label => $url)
                            <li><a href="{{ $url }}" class="text-white/85 hover:text-honey-300">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                    <h2 class="mt-8 font-sans text-sm font-semibold uppercase tracking-widest text-honey-300">{{ __('Help') }}</h2>
                    <ul class="mt-4 space-y-2">
                        @foreach ($help as $label => $url)
                            <li><a href="{{ $url }}" class="text-white/85 hover:text-honey-300">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="col-span-2 sm:col-span-1">
                    <h2 class="font-sans text-sm font-semibold uppercase tracking-widest text-honey-300">{{ __('Visit or call') }}</h2>
                    <ul class="mt-4 space-y-3 text-white/85">
                        @if ($site['address'])
                            <li class="flex gap-2"><x-ui.icon name="pin" class="mt-0.5 h-5 w-5 shrink-0 text-honey-300" />{{ $site['address'] }}</li>
                        @endif
                        @if ($site['phone'])
                            <li class="flex gap-2"><x-ui.icon name="phone" class="mt-0.5 h-5 w-5 shrink-0 text-honey-300" /><a href="tel:{{ preg_replace('/[^+\d]/', '', $site['phone']) }}" class="hover:text-honey-300">{{ $site['phone'] }}</a></li>
                        @endif
                        @if ($site['email'])
                            <li class="flex gap-2"><x-ui.icon name="mail" class="mt-0.5 h-5 w-5 shrink-0 text-honey-300" /><a href="mailto:{{ $site['email'] }}" class="break-all hover:text-honey-300">{{ $site['email'] }}</a></li>
                        @endif
                        @if ($site['hours'])
                            <li class="flex gap-2"><x-ui.icon name="clock" class="mt-0.5 h-5 w-5 shrink-0 text-honey-300" />{{ $site['hours'] }}</li>
                        @endif
                    </ul>
                </div>
            </nav>
        </div>

        <div class="mt-12 rounded-3xl bg-ink-800 p-6 sm:p-8">
            <div class="grid gap-6 lg:grid-cols-2 lg:items-center">
                <div>
                    <h2 class="font-display text-2xl font-semibold text-white">{{ __('Sweet news, once in a while') }}</h2>
                    <p class="mt-1 text-white/80">{{ __('New harvests, recipes and offers. No spam, unsubscribe any time.') }}</p>
                </div>
                <livewire:newsletter-form />
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-3 border-t border-white/15 pt-6 text-sm text-white/70 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ now()->year }} {{ $site['name'] }}. {{ __('All rights reserved.') }}</p>
            <p>{{ __('We accept mobile money, cards and cash on delivery.') }}</p>
        </div>

        <x-shop.developer-credit class="mt-4 text-xs text-white/60" />
    </div>
</footer>
