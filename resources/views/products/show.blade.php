@php
    $photos = $product->getMedia('images');
    $frames = max($photos->count(), 3);
    $firstPhoto = $photos->first();
    $category = $product->category;
    $facts = collect([
        'Origin' => $product->origin,
    ])->merge($product->attributeValues->mapWithKeys(fn ($value) => [$value->attribute->name => $value->value]))->filter();
    $totalReviews = $ratingBreakdown->sum();
@endphp

<x-shop-layout :title="$product->meta_title ?: $product->name" :description="$product->meta_description ?: $product->short_description" type="product" :image="$firstPhoto?->getUrl('large')">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <nav aria-label="Breadcrumb" class="text-sm text-ink-600">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-honey-800">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('shop.index') }}" class="hover:text-honey-800">Shop</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('categories.show', $category) }}" class="hover:text-honey-800">{{ $category->name }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink-900">{{ $product->name }}</li>
            </ol>
        </nav>

        @unless ($product->isPublished())
            <p class="mt-4 rounded-2xl bg-ink-800 px-4 py-3 text-white" role="status">Preview: this product is switched off and hidden from customers.</p>
        @endunless

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-16">
            {{-- Gallery --}}
            <div x-data="{ current: 0 }" class="lg:sticky lg:top-32 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-[2rem] bg-honey-50 shadow-card">
                    @for ($i = 0; $i < $frames; $i++)
                        <div x-show="current === {{ $i }}" @if ($i > 0) x-cloak @endif class="absolute inset-0" role="group" aria-roledescription="slide" aria-label="Image {{ $i + 1 }} of {{ $frames }}">
                            <x-product-image :product="$product" :index="$i" conversion="large" :eager="$i === 0" sizes="(min-width: 1024px) 50vw, 100vw" />
                        </div>
                    @endfor
                </div>

                <ul class="mt-4 grid grid-cols-4 gap-3 sm:grid-cols-5">
                    @for ($i = 0; $i < $frames; $i++)
                        <li>
                            <button type="button" @click="current = {{ $i }}" :aria-current="current === {{ $i }}" aria-label="Show image {{ $i + 1 }}"
                                    class="aspect-square w-full overflow-hidden rounded-2xl bg-honey-50 ring-2 ring-transparent transition" :class="current === {{ $i }} ? '!ring-honey-600' : 'hover:ring-ink-200'">
                                <x-product-image :product="$product" :index="$i" conversion="thumb" sizes="120px" />
                            </button>
                        </li>
                    @endfor
                </ul>
            </div>

            {{-- Buy box --}}
            <div>
                <a href="{{ route('categories.show', $category) }}" class="text-sm font-semibold uppercase tracking-widest text-honey-700 hover:text-honey-800">{{ $category->name }}</a>
                <div class="mt-2 flex items-start justify-between gap-4">
                    <h1 class="text-4xl font-semibold leading-tight sm:text-5xl">{{ $product->name }}</h1>
                    <x-wishlist-button :product="$product" :active="in_array($product->id, $wishlistIds, true)" class="shrink-0" />
                </div>

                @if ($product->rating_count > 0)
                    <a href="#reviews" class="mt-3 inline-flex"><x-rating-stars :rating="$product->rating_average" :count="$product->rating_count" /></a>
                @endif

                <p class="mt-5 text-lg text-ink-700">{{ $product->short_description }}</p>

                <div class="mt-6 border-t border-ink-100 pt-6">
                    <livewire:product-purchase :product="$product" />
                </div>

                @if ($whatsappUrl)
                    <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="mt-6 inline-flex min-h-11 items-center gap-2 rounded-full px-4 font-medium text-ink-800 ring-1 ring-inset ring-ink-300 hover:bg-mist">
                        <x-ui.icon name="chat" class="h-5 w-5" /> Ask about this product on WhatsApp
                    </a>
                @endif

                @if ($product->badges)
                    <ul class="mt-8 grid gap-2 sm:grid-cols-2">
                        @foreach ($product->badges as $badge)
                            <li class="flex items-center gap-2 text-ink-800"><x-ui.icon name="check" class="h-5 w-5 shrink-0 text-honey-700" /> {{ $badge }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- Details --}}
        <div class="mt-16 grid gap-10 lg:grid-cols-3">
            <section class="lg:col-span-2" aria-labelledby="about-heading">
                <h2 id="about-heading" class="text-3xl font-semibold">About this product</h2>
                <x-markdown :text="$product->description" class="mt-5 text-lg" />

                @if ($facts->isNotEmpty())
                    <dl class="mt-8 grid gap-x-8 gap-y-4 rounded-3xl bg-white p-6 shadow-card sm:grid-cols-2">
                        @foreach ($facts as $label => $value)
                            <div><dt class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ $label }}</dt><dd class="mt-1 text-lg">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </section>

            <aside class="space-y-3 lg:pt-14" aria-label="More details">
                @foreach ([
                    'Tasting notes' => $product->tasting_notes,
                    'Nutrition' => $product->nutrition,
                    'Storage & use' => $product->usage_instructions,
                ] as $label => $text)
                    @if ($text)
                        <details class="group rounded-2xl bg-white p-5 shadow-card" @if ($loop->first) open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold">
                                {{ $label }} <x-ui.icon name="chevron-down" class="h-5 w-5 transition group-open:rotate-180" />
                            </summary>
                            <p class="mt-3 text-ink-700">{{ $text }}</p>
                        </details>
                    @endif
                @endforeach
            </aside>
        </div>

        {{-- Reviews --}}
        <section id="reviews" class="mt-16" aria-labelledby="reviews-heading">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="reviews-heading" class="text-3xl font-semibold">Customer reviews</h2>
                @switch ($reviewState)
                    @case('can')
                        <x-button variant="secondary" :href="route('products.reviews.create', $product)">Write a review</x-button>
                        @break
                    @case('reviewed')
                        <p class="text-ink-600">You've reviewed this product. Thank you!</p>
                        @break
                    @case('guest')
                        <p class="text-ink-600"><a href="{{ route('login') }}" class="font-medium text-honey-800 underline underline-offset-2">Sign in</a> to review products you've bought.</p>
                        @break
                    @default
                        <p class="text-ink-600">Only customers who have received this product can review it.</p>
                @endswitch
            </div>

            @if ($totalReviews > 0)
                <div class="mt-6 grid gap-8 lg:grid-cols-3">
                    <div class="rounded-3xl bg-white p-6 shadow-card">
                        <p class="font-display text-5xl font-bold">{{ number_format($product->rating_average, 1) }}</p>
                        <x-rating-stars :rating="$product->rating_average" class="mt-2" />
                        <p class="mt-1 text-sm text-ink-600">Based on {{ $totalReviews }} {{ Str::plural('review', $totalReviews) }}</p>
                        <dl class="mt-5 space-y-2">
                            @foreach ([5, 4, 3, 2, 1] as $stars)
                                <div class="flex items-center gap-3 text-sm">
                                    <dt class="w-12 shrink-0">{{ $stars }} star{{ $stars > 1 ? 's' : '' }}</dt>
                                    <dd class="flex-1"><span class="block h-2 overflow-hidden rounded-full bg-ink-100"><span class="block h-full rounded-full bg-honey-500" style="width: {{ round(($ratingBreakdown[$stars] ?? 0) / $totalReviews * 100) }}%"></span></span></dd>
                                    <dd class="w-6 text-right text-ink-600">{{ $ratingBreakdown[$stars] ?? 0 }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>

                    <ul class="space-y-4 lg:col-span-2">
                        @foreach ($reviews as $review)
                            <li class="rounded-3xl bg-white p-6 shadow-card">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-rating-stars :rating="$review->rating" />
                                    <time datetime="{{ $review->created_at->toDateString() }}" class="text-sm text-ink-600">{{ $review->created_at->diffForHumans() }}</time>
                                </div>
                                @if ($review->title)
                                    <h3 class="mt-3 text-lg font-semibold">{{ $review->title }}</h3>
                                @endif
                                <p class="mt-2 text-ink-800">{{ $review->body }}</p>
                                <p class="mt-4 flex flex-wrap items-center gap-2 text-sm font-medium">
                                    {{ $review->authorName() }}
                                    @if ($review->is_verified_purchase)
                                        <x-badge tone="honey"><x-ui.icon name="check" class="h-3.5 w-3.5" /> Verified purchase</x-badge>
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @else
                <p class="mt-4 text-lg text-ink-600">No reviews yet.</p>
            @endif
        </section>

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <section class="mt-16" aria-labelledby="related-heading">
                <h2 id="related-heading" class="text-3xl font-semibold">You might also like</h2>
                <ul class="mt-8 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <li class="flex"><x-product-card :product="$item" class="w-full" /></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-shop-layout>
