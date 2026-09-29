<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
    <form method="GET" action="{{ route('shop.index') }}" role="search">
        <label for="header-search" class="sr-only">{{ __('Search products') }}</label>
        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-ink-500" />
            <input id="header-search" name="q" type="search" wire:model.live.debounce.250ms="query" @focus="open = true" @input="open = true"
                   autocomplete="off" placeholder="{{ __('Search honey, comb, gifts…') }}" role="combobox" aria-autocomplete="list" aria-controls="search-suggestions" :aria-expanded="open"
                   class="w-full rounded-full border-0 bg-white py-3 pl-12 pr-4 ring-1 ring-inset ring-ink-400 placeholder:text-ink-500 focus:ring-2 focus:ring-honey-600">
        </div>
    </form>

    @if (mb_strlen(trim($query)) >= \App\Livewire\SearchBox::MIN_LENGTH)
        <div id="search-suggestions" x-show="open" x-cloak class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-ink-100">
            @if ($this->suggestions->isNotEmpty())
                <ul role="listbox" aria-label="{{ __('Suggestions') }}" class="divide-y divide-ink-50">
                    @foreach ($this->suggestions as $product)
                        <li role="option" wire:key="suggestion-{{ $product->id }}">
                            <a href="{{ route('products.show', $product) }}" class="flex items-center gap-3 px-3 py-2.5 hover:bg-honey-50 focus-visible:bg-honey-50">
                                <span class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-honey-50"><x-product-image :product="$product" conversion="thumb" sizes="48px" /></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $product->tr('name') }}</span>
                                    @if ($product->price_from !== null)
                                        <span class="block text-sm text-ink-600">{{ \App\Support\Money::format($product->price_from) }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-4 py-3 text-ink-600" role="status">{{ __('No matches for “:term”', ['term' => trim($query)]) }}</p>
            @endif
            <a href="{{ route('shop.index', ['q' => trim($query)]) }}" class="block border-t border-ink-100 bg-white px-4 py-3 text-sm font-semibold text-honey-800 hover:bg-honey-50">{{ __('See all results') }}</a>
        </div>
    @endif
</div>
