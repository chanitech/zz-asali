@php
    $category = $this->category;
    $products = $this->products;
    $chips = $this->chips;
    $searching = trim($search) !== '';
    $attributeProperties = ['honey-type' => 'type', 'floral-source' => 'source'];
@endphp

<div x-data="{ filters: false, desktop: window.matchMedia('(min-width: 1024px)').matches }"
     x-init="window.matchMedia('(min-width: 1024px)').addEventListener('change', e => desktop = e.matches)"
     @keydown.escape.window="filters = false">

    <x-photo-banner :image="$category ? ($category->getFirstMediaUrl('image') ?: \App\Support\StockPhoto::forCategory($category->slug)) : \App\Support\StockPhoto::url('jars-dipper')">
        <nav aria-label="{{ __('Breadcrumb') }}" class="text-sm text-white/80">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-honey-300">{{ __('Home') }}</a></li>
                <li aria-hidden="true">/</li>
                @if ($category)
                    <li><a href="{{ route('shop.index') }}" class="hover:text-honey-300">{{ __('Shop') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="text-white">{{ $category->tr('name') }}</li>
                @else
                    <li aria-current="page" class="text-white">{{ __('Shop') }}</li>
                @endif
            </ol>
        </nav>

        <h1 class="mt-3 text-4xl font-bold text-white sm:text-6xl">
            @if ($searching)
                {{ __('Results for “:term”', ['term' => $search]) }}
            @else
                {{ $category?->tr('name') ?? __('All products') }}
            @endif
        </h1>
        @if ($category?->description && ! $searching)
            <p class="mt-3 max-w-2xl text-lg text-white/90">{{ $category->tr('description') }}</p>
        @endif
    </x-photo-banner>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between gap-3 lg:hidden">
            <x-button variant="secondary" size="sm" @click="filters = true" aria-controls="filters">
                <x-ui.icon name="filter" class="h-4 w-4" /> {{ __('Filters') }}
                @if (count($chips))
                    <span class="rounded-full bg-chili-600 px-2 text-xs text-white">{{ count($chips) }}</span>
                @endif
            </x-button>
            <p class="text-sm text-ink-600" aria-live="polite">{{ trans_choice(':count product|:count products', $products->total()) }}</p>
        </div>

        <div class="lg:grid lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-10">
            <div x-show="filters" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-ink-950/50 lg:hidden" @click="filters = false"></div>

            <aside id="filters" aria-label="{{ __('Filters') }}"
                   class="fixed inset-y-0 left-0 z-50 w-80 max-w-[88vw] overflow-y-auto max-lg:-translate-x-full bg-white p-5 shadow-lift transition-transform duration-200 lg:static lg:z-auto lg:w-auto lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none"
                   :class="filters && 'max-lg:!translate-x-0'"
                   :inert="! desktop && ! filters">
                <div class="mb-4 flex items-center justify-between lg:hidden">
                    <h2 class="text-xl font-semibold">{{ __('Filters') }}</h2>
                    <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full hover:bg-ink-100" @click="filters = false" aria-label="{{ __('Close filters') }}">
                        <x-ui.icon name="close" class="h-6 w-6" />
                    </button>
                </div>

                <div class="space-y-8">
                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Category') }}</legend>
                        <ul class="mt-3 space-y-1">
                            <li>
                                <a href="{{ route('shop.index') }}" @class(['block rounded-lg px-3 py-2 hover:bg-honey-50', 'bg-honey-100 font-semibold' => ! $category])>{{ __('All products') }}</a>
                            </li>
                            @foreach ($this->categories as $item)
                                <li>
                                    <a href="{{ route('categories.show', $item) }}" @class(['flex items-center justify-between rounded-lg px-3 py-2 hover:bg-honey-50', 'bg-honey-100 font-semibold' => $category?->is($item)])>
                                        {{ $item->tr('name') }}
                                        <span class="text-sm text-ink-500">{{ $item->products_count }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Availability') }}</legend>
                        <label class="mt-3 flex min-h-10 cursor-pointer items-center gap-3">
                            <input type="checkbox" wire:model.live="inStock" class="h-5 w-5 rounded border-ink-400 text-honey-600 focus:ring-honey-600">
                            {{ __('In stock only') }}
                        </label>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Price (:symbol)', ['symbol' => \App\Support\Money::symbol()]) }}</legend>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="sr-only" for="price-min">{{ __('Minimum price') }}</label>
                            <input id="price-min" type="number" min="0" inputmode="decimal" placeholder="{{ __('Min') }}" wire:model.live.debounce.600ms="min" class="w-full rounded-lg border-ink-400 bg-white focus:border-honey-600 focus:ring-honey-600">
                            <span aria-hidden="true">–</span>
                            <label class="sr-only" for="price-max">{{ __('Maximum price') }}</label>
                            <input id="price-max" type="number" min="0" inputmode="decimal" placeholder="{{ __('Max') }}" wire:model.live.debounce.600ms="max" class="w-full rounded-lg border-ink-400 bg-white focus:border-honey-600 focus:ring-honey-600">
                        </div>
                    </fieldset>

                    @foreach ($attributeProperties as $attributeSlug => $property)
                        @if ($attribute = $this->facets->get($attributeSlug))
                            <fieldset>
                                <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ $attribute->tr('name') }}</legend>
                                <div class="mt-3 space-y-1">
                                    @foreach ($attribute->values as $value)
                                        <label class="flex min-h-10 cursor-pointer items-center gap-3">
                                            <input type="checkbox" wire:model.live="{{ $property }}" value="{{ $value->slug }}" class="h-5 w-5 rounded border-ink-400 text-honey-600 focus:ring-honey-600">
                                            {{ $value->tr('value') }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    @endforeach

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Size') }}</legend>
                        <div class="mt-3 space-y-1">
                            @foreach (\App\Livewire\Shop\ProductIndex::SIZES as $key => [$label])
                                <label class="flex min-h-10 cursor-pointer items-center gap-3">
                                    <input type="checkbox" wire:model.live="size" value="{{ $key }}" class="h-5 w-5 rounded border-ink-400 text-honey-600 focus:ring-honey-600">
                                    {{ __($label) }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if (count($chips) || $searching)
                        <x-button variant="secondary" size="sm" class="w-full" wire:click="clearFilters">{{ __('Clear all filters') }}</x-button>
                    @endif

                    <x-button variant="dark" size="sm" class="w-full lg:hidden" @click="filters = false">{{ trans_choice('Show :count product|Show :count products', $products->total()) }}</x-button>
                </div>
            </aside>

            <section id="results" class="min-w-0" aria-labelledby="results-heading">
                <h2 id="results-heading" class="sr-only">{{ __('Products') }}</h2>

                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="hidden text-ink-600 lg:block" aria-live="polite">{{ trans_choice(':count product|:count products', $products->total()) }}</p>

                    <div class="flex items-center gap-2 max-lg:ml-auto">
                        <label for="sort" class="text-sm text-ink-600">{{ __('Sort by') }}</label>
                        <select id="sort" wire:model.live="sort" class="rounded-full border-ink-400 bg-white py-2 pl-4 pr-9 text-sm focus:border-honey-600 focus:ring-honey-600">
                            <option value="">{{ $searching ? __('Best match') : __('Featured') }}</option>
                            @foreach (collect(\App\Livewire\Shop\ProductIndex::SORTS)->except('featured') as $key => $label)
                                <option value="{{ $key }}">{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if (count($chips))
                    <ul class="mb-6 flex flex-wrap gap-2" aria-label="{{ __('Active filters') }}">
                        @foreach ($chips as $chip)
                            <li wire:key="chip-{{ $chip['group'] }}-{{ $chip['value'] }}">
                                <button type="button" wire:click="removeFilter('{{ $chip['group'] }}'{!! $chip['value'] !== null ? ", '".e($chip['value'])."'" : '' !!})" class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-honey-100 px-3 text-sm font-medium text-honey-800 hover:bg-honey-200">
                                    {{ $chip['label'] }}
                                    <x-ui.icon name="close" class="h-4 w-4" />
                                    <span class="sr-only">{{ __('Remove filter') }}</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div wire:loading.class="opacity-50" wire:target="search,type,source,size,min,max,inStock,sort,clearFilters,removeFilter,gotoPage,nextPage,previousPage" class="transition-opacity">
                    @if ($products->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3">
                            @foreach ($products as $product)
                                <li wire:key="product-{{ $product->id }}" class="animate-fade-in-up flex" style="animation-delay: {{ $loop->index * 60 }}ms"><x-product-card :product="$product" class="w-full" /></li>
                            @endforeach
                        </ul>

                        <div class="mt-10">
                            {{ $products->links(data: ['scrollTo' => '#results']) }}
                        </div>
                    @else
                        <div class="rounded-3xl bg-white p-10 text-center shadow-card">
                            <x-ui.icon name="search" class="mx-auto h-10 w-10 text-honey-600" />
                            <h3 class="mt-4 text-2xl font-semibold">{{ __('Nothing matches yet') }}</h3>
                            <p class="mt-2 text-ink-600">{{ __('Try removing a filter or searching for something else.') }}</p>
                            <x-button class="mt-6" wire:click="clearFilters">{{ __('Clear all filters') }}</x-button>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
