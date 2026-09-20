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

    <section class="border-b border-bark-100 bg-honeycomb">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
            <nav aria-label="Breadcrumb" class="text-sm text-bark-600">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a href="{{ route('home') }}" class="hover:text-honey-800">Home</a></li>
                    <li aria-hidden="true">/</li>
                    @if ($category)
                        <li><a href="{{ route('shop.index') }}" class="hover:text-honey-800">Shop</a></li>
                        <li aria-hidden="true">/</li>
                        <li aria-current="page" class="text-bark-900">{{ $category->name }}</li>
                    @else
                        <li aria-current="page" class="text-bark-900">Shop</li>
                    @endif
                </ol>
            </nav>

            <h1 class="mt-3 text-4xl font-semibold sm:text-5xl">
                @if ($searching)
                    Results for &ldquo;{{ $search }}&rdquo;
                @else
                    {{ $category?->name ?? 'All products' }}
                @endif
            </h1>
            @if ($category?->description && ! $searching)
                <p class="mt-3 max-w-2xl text-lg text-bark-700">{{ $category->description }}</p>
            @endif
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="mb-6 flex items-center justify-between gap-3 lg:hidden">
            <x-button variant="secondary" size="sm" @click="filters = true" aria-controls="filters">
                <x-ui.icon name="filter" class="h-4 w-4" /> Filters
                @if (count($chips))
                    <span class="rounded-full bg-honey-500 px-2 text-xs text-bark-900">{{ count($chips) }}</span>
                @endif
            </x-button>
            <p class="text-sm text-bark-600" aria-live="polite">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
        </div>

        <div class="lg:grid lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-10">
            <div x-show="filters" x-cloak x-transition.opacity class="fixed inset-0 z-40 bg-bark-950/50 lg:hidden" @click="filters = false"></div>

            <aside id="filters" aria-label="Filters"
                   class="fixed inset-y-0 left-0 z-50 w-80 max-w-[88vw] overflow-y-auto max-lg:-translate-x-full bg-cream p-5 shadow-lift transition-transform duration-200 lg:static lg:z-auto lg:w-auto lg:overflow-visible lg:bg-transparent lg:p-0 lg:shadow-none"
                   :class="filters && 'max-lg:!translate-x-0'"
                   :inert="! desktop && ! filters">
                <div class="mb-4 flex items-center justify-between lg:hidden">
                    <h2 class="text-xl font-semibold">Filters</h2>
                    <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-full hover:bg-bark-100" @click="filters = false" aria-label="Close filters">
                        <x-ui.icon name="close" class="h-6 w-6" />
                    </button>
                </div>

                <div class="space-y-8">
                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-bark-600">Category</legend>
                        <ul class="mt-3 space-y-1">
                            <li>
                                <a href="{{ route('shop.index') }}" @class(['block rounded-lg px-3 py-2 hover:bg-honey-50', 'bg-honey-100 font-semibold' => ! $category])>All products</a>
                            </li>
                            @foreach ($this->categories as $item)
                                <li>
                                    <a href="{{ route('categories.show', $item) }}" @class(['flex items-center justify-between rounded-lg px-3 py-2 hover:bg-honey-50', 'bg-honey-100 font-semibold' => $category?->is($item)])>
                                        {{ $item->name }}
                                        <span class="text-sm text-bark-500">{{ $item->products_count }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-bark-600">Availability</legend>
                        <label class="mt-3 flex min-h-10 cursor-pointer items-center gap-3">
                            <input type="checkbox" wire:model.live="inStock" class="h-5 w-5 rounded border-bark-300 text-honey-600 focus:ring-honey-600">
                            In stock only
                        </label>
                    </fieldset>

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-bark-600">Price ({{ \App\Support\Money::symbol() }})</legend>
                        <div class="mt-3 flex items-center gap-2">
                            <label class="sr-only" for="price-min">Minimum price</label>
                            <input id="price-min" type="number" min="0" inputmode="decimal" placeholder="Min" wire:model.live.debounce.600ms="min" class="w-full rounded-lg border-bark-200 bg-white focus:border-honey-600 focus:ring-honey-600">
                            <span aria-hidden="true">–</span>
                            <label class="sr-only" for="price-max">Maximum price</label>
                            <input id="price-max" type="number" min="0" inputmode="decimal" placeholder="Max" wire:model.live.debounce.600ms="max" class="w-full rounded-lg border-bark-200 bg-white focus:border-honey-600 focus:ring-honey-600">
                        </div>
                    </fieldset>

                    @foreach ($attributeProperties as $attributeSlug => $property)
                        @if ($attribute = $this->facets->get($attributeSlug))
                            <fieldset>
                                <legend class="text-sm font-semibold uppercase tracking-widest text-bark-600">{{ $attribute->name }}</legend>
                                <div class="mt-3 space-y-1">
                                    @foreach ($attribute->values as $value)
                                        <label class="flex min-h-10 cursor-pointer items-center gap-3">
                                            <input type="checkbox" wire:model.live="{{ $property }}" value="{{ $value->slug }}" class="h-5 w-5 rounded border-bark-300 text-honey-600 focus:ring-honey-600">
                                            {{ $value->value }}
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    @endforeach

                    <fieldset>
                        <legend class="text-sm font-semibold uppercase tracking-widest text-bark-600">Size</legend>
                        <div class="mt-3 space-y-1">
                            @foreach (\App\Livewire\Shop\ProductIndex::SIZES as $key => [$label])
                                <label class="flex min-h-10 cursor-pointer items-center gap-3">
                                    <input type="checkbox" wire:model.live="size" value="{{ $key }}" class="h-5 w-5 rounded border-bark-300 text-honey-600 focus:ring-honey-600">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    @if (count($chips) || $searching)
                        <x-button variant="secondary" size="sm" class="w-full" wire:click="clearFilters">Clear all filters</x-button>
                    @endif

                    <x-button variant="dark" size="sm" class="w-full lg:hidden" @click="filters = false">Show {{ $products->total() }} {{ Str::plural('product', $products->total()) }}</x-button>
                </div>
            </aside>

            <section id="results" class="min-w-0" aria-labelledby="results-heading">
                <h2 id="results-heading" class="sr-only">Products</h2>

                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <p class="hidden text-bark-600 lg:block" aria-live="polite">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>

                    <div class="flex items-center gap-2 max-lg:ml-auto">
                        <label for="sort" class="text-sm text-bark-600">Sort by</label>
                        <select id="sort" wire:model.live="sort" class="rounded-full border-bark-200 bg-white py-2 pl-4 pr-9 text-sm focus:border-honey-600 focus:ring-honey-600">
                            <option value="">{{ $searching ? 'Best match' : 'Featured' }}</option>
                            @foreach (collect(\App\Livewire\Shop\ProductIndex::SORTS)->except('featured') as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                @if (count($chips))
                    <ul class="mb-6 flex flex-wrap gap-2" aria-label="Active filters">
                        @foreach ($chips as $chip)
                            <li wire:key="chip-{{ $chip['group'] }}-{{ $chip['value'] }}">
                                <button type="button" wire:click="removeFilter('{{ $chip['group'] }}'{!! $chip['value'] !== null ? ", '".e($chip['value'])."'" : '' !!})" class="inline-flex min-h-9 items-center gap-1.5 rounded-full bg-honey-100 px-3 text-sm font-medium text-honey-800 hover:bg-honey-200">
                                    {{ $chip['label'] }}
                                    <x-ui.icon name="close" class="h-4 w-4" />
                                    <span class="sr-only">Remove filter</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div wire:loading.class="opacity-50" wire:target="search,type,source,size,min,max,inStock,sort,clearFilters,removeFilter,gotoPage,nextPage,previousPage" class="transition-opacity">
                    @if ($products->isNotEmpty())
                        <ul class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-3">
                            @foreach ($products as $product)
                                <li wire:key="product-{{ $product->id }}" class="flex"><x-product-card :product="$product" class="w-full" /></li>
                            @endforeach
                        </ul>

                        <div class="mt-10">
                            {{ $products->links(data: ['scrollTo' => '#results']) }}
                        </div>
                    @else
                        <div class="rounded-3xl bg-white p-10 text-center shadow-card">
                            <x-ui.icon name="search" class="mx-auto h-10 w-10 text-honey-600" />
                            <h3 class="mt-4 text-2xl font-semibold">Nothing matches yet</h3>
                            <p class="mt-2 text-bark-600">Try removing a filter or searching for something else.</p>
                            <x-button class="mt-6" wire:click="clearFilters">Clear all filters</x-button>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
