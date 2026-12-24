@props(['category'])

<a href="{{ route('categories.show', $category) }}" {{ $attributes->class('group relative isolate flex h-60 overflow-hidden rounded-3xl bg-ink-900 shadow-card transition duration-300 hover:-translate-y-1.5 hover:shadow-lift sm:h-80') }}>
    <img src="{{ $category->getFirstMediaUrl('image', 'card') ?: \App\Support\StockPhoto::forCategory($category->slug) }}" alt="" loading="lazy" decoding="async"
         class="absolute inset-0 -z-10 h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-110">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950/90 via-ink-950/35 to-transparent" aria-hidden="true"></div>

    <div class="mt-auto flex w-full items-end justify-between gap-3 p-4 sm:p-6">
        <div class="min-w-0">
            <h3 class="text-lg font-bold leading-snug text-white [text-shadow:0_1px_12px_rgba(23,17,11,0.6)] sm:text-2xl">{{ $category->tr('name') }}</h3>
            @isset($category->products_count)
                <span class="mt-1 block text-sm font-medium text-honey-200">{{ trans_choice(':count product|:count products', $category->products_count) }}</span>
            @endisset
        </div>
        <span class="hidden h-11 w-11 shrink-0 translate-x-2 items-center justify-center rounded-full bg-chili-600 text-white opacity-0 shadow-lift transition duration-300 group-hover:translate-x-0 group-hover:opacity-100 group-focus-visible:translate-x-0 group-focus-visible:opacity-100 sm:inline-flex" aria-hidden="true">
            <x-ui.icon name="arrow-right" class="h-5 w-5" />
        </span>
    </div>
</a>
