@props(['product'])

@php
    $variants = $product->variants;
    $inStock = $product->in_stock;
    $onSale = $variants->contains(fn ($variant) => $variant->isOnSale());
    $from = $product->price_from;
@endphp

<article {{ $attributes->class('group relative flex flex-col overflow-hidden rounded-3xl bg-white shadow-card transition duration-300 hover:-translate-y-1.5 hover:shadow-lift') }}>
    <div class="relative aspect-square overflow-hidden bg-honey-50">
        <div class="h-full w-full transition-transform duration-[1200ms] ease-out group-hover:scale-110">
            <x-product-image :product="$product" />
        </div>

        <x-wishlist-button :product="$product" :active="in_array($product->id, $wishlistIds ?? [], true)" class="absolute right-3 top-3 z-10" />

        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5">
            @unless ($inStock)
                <x-badge tone="ink">{{ __('Sold out') }}</x-badge>
            @else
                @if ($onSale)
                    <x-badge tone="red">{{ __('Sale') }}</x-badge>
                @endif
                @if ($product->is_wholesale_only)
                    <x-badge tone="leaf">{{ __('Wholesale') }}</x-badge>
                @endif
            @endunless
        </div>
    </div>

    <div class="flex flex-1 flex-col gap-1.5 p-4 sm:p-5">
        <p class="text-xs font-semibold uppercase tracking-wider text-honey-700">{{ $product->category->tr('name') }}</p>

        <h3 class="text-lg font-semibold leading-snug">
            <a href="{{ route('products.show', $product) }}" class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none focus-visible:after:rounded-3xl focus-visible:after:ring-2 focus-visible:after:ring-honey-700">{{ $product->tr('name') }}</a>
        </h3>

        @if ($product->rating_count > 0)
            <x-rating-stars :rating="$product->rating_average" :count="$product->rating_count" />
        @endif

        <p class="mt-auto pt-2 text-ink-800">
            @if ($from !== null)
                @if ($variants->count() > 1)
                    <span class="text-sm text-ink-600">{{ __('From') }}</span>
                @endif
                <x-price :amount="$from" class="ml-1 text-lg" />
            @endif
        </p>
    </div>
</article>
