<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false" class="relative">
    <form method="GET" action="{{ route('shop.index') }}" role="search">
        <label for="header-search" class="sr-only">Search products</label>
        <div class="relative">
            <x-ui.icon name="search" class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-bark-500" />
            <input id="header-search" name="q" type="search" wire:model.live.debounce.250ms="query" @focus="open = true" @input="open = true"
                   autocomplete="off" placeholder="Search honey, comb, gifts…" role="combobox" aria-autocomplete="list" aria-controls="search-suggestions" :aria-expanded="open"
                   class="w-full rounded-full border-0 bg-white py-3 pl-12 pr-4 ring-1 ring-inset ring-bark-200 placeholder:text-bark-500 focus:ring-2 focus:ring-honey-600">
        </div>
    </form>

    @if (mb_strlen(trim($query)) >= \App\Livewire\SearchBox::MIN_LENGTH)
        <div id="search-suggestions" x-show="open" x-cloak class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-2xl bg-white shadow-lift ring-1 ring-bark-100">
            @if ($this->suggestions->isNotEmpty())
                <ul role="listbox" aria-label="Suggestions" class="divide-y divide-bark-50">
                    @foreach ($this->suggestions as $product)
                        <li role="option" wire:key="suggestion-{{ $product->id }}">
                            <a href="{{ route('products.show', $product) }}" class="flex items-center gap-3 px-3 py-2.5 hover:bg-honey-50 focus-visible:bg-honey-50">
                                <span class="h-12 w-12 shrink-0 overflow-hidden rounded-lg bg-honey-50"><x-product-image :product="$product" conversion="thumb" sizes="48px" /></span>
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $product->name }}</span>
                                    @if ($product->price_from !== null)
                                        <span class="block text-sm text-bark-600">{{ \App\Support\Money::format($product->price_from) }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="px-4 py-3 text-bark-600" role="status">No matches for &ldquo;{{ trim($query) }}&rdquo;</p>
            @endif
            <a href="{{ route('shop.index', ['q' => trim($query)]) }}" class="block border-t border-bark-100 bg-cream px-4 py-3 text-sm font-semibold text-honey-800 hover:bg-honey-50">See all results</a>
        </div>
    @endif
</div>
