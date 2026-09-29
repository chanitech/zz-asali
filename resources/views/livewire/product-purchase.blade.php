@php
    $variant = $this->variant;
    $variants = $this->variants;
@endphp

<div>
    @if (! $this->canBuy)
        <div class="rounded-2xl bg-leaf-50 p-5 ring-1 ring-leaf-200">
            <p class="font-semibold text-leaf-800">{{ __('Wholesale accounts only') }}</p>
            <p class="mt-1 text-ink-700">{{ __('This product is sold to approved trade customers. Apply for a wholesale account to see prices and order.') }}</p>
            <x-button class="mt-4" variant="dark" :href="Route::has('wholesale.create') ? route('wholesale.create') : route('login')">{{ __('Apply for wholesale') }}</x-button>
        </div>
    @elseif ($variant === null)
        <p class="rounded-2xl bg-ink-100 p-5 font-medium">{{ __('This product is not available right now.') }}</p>
    @else
        <div>
            <p class="text-3xl" aria-live="polite">
                <x-price :amount="$this->unitPrice" :compare-at="$this->isWholesaleBuyer && $this->unitPrice < $variant->price ? $variant->price : $variant->compare_at_price" />
                @if ($this->isWholesaleBuyer && $this->unitPrice < $variant->price)
                    <x-badge tone="leaf" class="ml-2 align-middle">{{ __('Trade price') }}</x-badge>
                @endif
            </p>

            @if ($variant->isInStock())
                <p class="mt-2 flex items-center gap-2 text-sm font-medium {{ $variant->isLowStock() ? 'text-honey-800' : 'text-leaf-700' }}">
                    <x-ui.icon name="check" class="h-4 w-4" />
                    {{ $variant->isLowStock() ? __('Only :count left in stock', ['count' => $variant->stock]) : __('In stock') }}
                </p>
            @else
                <p class="mt-2 text-sm font-medium text-chili-700">{{ __('Sold out') }}</p>
            @endif
        </div>

        @if ($variants->count() > 1)
            <fieldset class="mt-6">
                <legend class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Size') }}</legend>
                <div class="mt-3 flex flex-wrap gap-2" role="radiogroup">
                    @foreach ($variants as $option)
                        <button type="button" wire:click="selectVariant({{ $option->id }})" wire:key="variant-{{ $option->id }}"
                                role="radio" aria-checked="{{ $option->id === $variant->id ? 'true' : 'false' }}"
                                @class([
                                    'min-h-12 rounded-full px-5 font-medium transition-colors',
                                    'bg-leaf-700 text-white shadow-sm' => $option->id === $variant->id,
                                    'bg-white text-ink-800 ring-1 ring-inset ring-ink-200 hover:ring-ink-500' => $option->id !== $variant->id,
                                    'opacity-60' => ! $option->isInStock(),
                                ])>
                            {{ $option->tr('label') }}
                            @unless ($option->isInStock())
                                <span class="sr-only">{{ __('(sold out)') }}</span>
                            @endunless
                        </button>
                    @endforeach
                </div>
            </fieldset>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-3">
            <div class="inline-flex items-center rounded-full bg-white ring-1 ring-inset ring-ink-200" role="group" aria-label="{{ __('Quantity') }}">
                <button type="button" wire:click="decrement" @disabled($quantity <= 1 || ! $variant->isInStock()) class="inline-flex h-12 w-12 items-center justify-center rounded-full hover:bg-ink-100 disabled:opacity-40" aria-label="{{ __('Decrease quantity') }}">
                    <x-ui.icon name="minus" class="h-5 w-5" />
                </button>
                <input type="number" wire:model.blur="quantity" min="1" max="{{ $this->maxQuantity }}" @disabled(! $variant->isInStock()) aria-label="{{ __('Quantity') }}"
                       class="w-14 border-0 bg-transparent p-0 text-center text-lg font-semibold focus:ring-0 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
                <button type="button" wire:click="increment" @disabled($quantity >= $this->maxQuantity || ! $variant->isInStock()) class="inline-flex h-12 w-12 items-center justify-center rounded-full hover:bg-ink-100 disabled:opacity-40" aria-label="{{ __('Increase quantity') }}">
                    <x-ui.icon name="plus" class="h-5 w-5" />
                </button>
            </div>

            <x-button size="lg" class="min-w-48 flex-1 sm:flex-none" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" :disabled="! $variant->isInStock()">
                <x-ui.icon name="bag" class="h-5 w-5" /> {{ __('Add to cart') }}
            </x-button>
        </div>

        @error('cart')
            <p class="mt-3 rounded-xl bg-chili-50 px-4 py-3 text-sm font-medium text-chili-800" role="alert">{{ $message }}</p>
        @enderror

        @if ($this->isWholesaleBuyer && $this->tiers->isNotEmpty())
            <div class="mt-6 overflow-hidden rounded-2xl bg-leaf-50 ring-1 ring-leaf-200">
                <p class="px-4 pt-3 text-sm font-semibold uppercase tracking-widest text-leaf-800">{{ __('Wholesale pricing') }}</p>
                <table class="mt-2 w-full text-left text-sm">
                    <caption class="sr-only">{{ __('Wholesale price tiers for :size', ['size' => $variant->tr('label')]) }}</caption>
                    <thead class="sr-only"><tr><th scope="col">{{ __('Quantity') }}</th><th scope="col">{{ __('Price each') }}</th></tr></thead>
                    <tbody class="divide-y divide-leaf-100">
                        @foreach ($this->tiers as $tier)
                            <tr>
                                <th scope="row" class="px-4 py-2 font-medium">{{ __(':count+ units', ['count' => $tier->min_quantity]) }}</th>
                                <td class="px-4 py-2 text-right"><x-price :amount="$tier->price" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif ($this->tiers->isNotEmpty() && Route::has('wholesale.create'))
            <p class="mt-5 text-sm text-ink-600">
                {{ __('Buying :count or more?', ['count' => $this->tiers->min('min_quantity')]) }}
                <a href="{{ route('wholesale.create') }}" class="font-semibold text-honey-800 underline underline-offset-2">{{ __('Ask about wholesale pricing') }}</a>.
            </p>
        @endif
    @endif
</div>
