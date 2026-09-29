<div x-data="{ open: false }" @open-cart.window="open = true; $wire.load()" @keydown.escape.window="open = false">
    <button type="button" @click="open = true; $wire.load()" aria-haspopup="dialog"
            class="relative inline-flex h-11 w-11 items-center justify-center rounded-full hover:bg-ink-100">
        <x-ui.icon name="bag" class="h-6 w-6" />
        @if ($this->count > 0)
            <span class="absolute -right-0.5 -top-0.5 inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-chili-600 px-1 text-xs font-bold text-white" aria-hidden="true">{{ min($this->count, 99) }}</span>
        @endif
        <span class="sr-only">{{ trans_choice('Cart, :count item|Cart, :count items', $this->count) }}</span>
    </button>

    <div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 bg-ink-950/50" @click="open = false" aria-hidden="true"></div>

    <aside x-show="open" x-cloak x-trap.noscroll="open" role="dialog" aria-modal="true" aria-label="{{ __('Your cart') }}"
           x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition duration-150" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
           class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md flex-col bg-white shadow-lift">
        <div class="flex items-center justify-between border-b border-ink-100 px-5 py-4">
            <h2 class="text-xl font-semibold">{{ __('Your cart') }}</h2>
            <button type="button" @click="open = false" class="inline-flex h-10 w-10 items-center justify-center rounded-full hover:bg-ink-100" aria-label="{{ __('Close cart') }}">
                <x-ui.icon name="close" class="h-6 w-6" />
            </button>
        </div>

        @if (! $loaded)
            <p class="flex-1 px-5 py-8 text-ink-600" role="status">{{ __('Loading your cart…') }}</p>
        @else
            @php($summary = $this->summary)

            @if ($summary->isEmpty())
                <div class="flex flex-1 flex-col items-center justify-center px-5 text-center">
                    <x-ui.icon name="bag" class="h-12 w-12 text-honey-600" />
                    <p class="mt-4 text-xl font-semibold">{{ __('Your cart is empty') }}</p>
                    <p class="mt-1 text-ink-600">{{ __('Find something sweet to fill it.') }}</p>
                    <x-button class="mt-6" :href="route('shop.index')">{{ __('Start shopping') }}</x-button>
                </div>
            @else
                <ul class="flex-1 divide-y divide-ink-100 overflow-y-auto px-5">
                    @foreach ($summary->lines as $line)
                        <li wire:key="mini-line-{{ $line->item->id }}" class="flex gap-4 py-4">
                            <a href="{{ route('products.show', $line->product) }}" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-honey-50">
                                <x-product-image :product="$line->product" conversion="thumb" sizes="80px" />
                            </a>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('products.show', $line->product) }}" class="block font-semibold leading-snug hover:text-honey-800">{{ $line->product->tr('name') }}</a>
                                <p class="text-sm text-ink-600">{{ $line->variant->tr('label') }} · <x-price :amount="$line->unitPrice" class="text-sm" /></p>
                                @if ($line->issue)
                                    <p class="mt-1 text-sm font-medium text-chili-800" role="alert">{{ $line->issue->label($line->variant) }}</p>
                                @endif
                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <div class="inline-flex items-center rounded-full ring-1 ring-inset ring-ink-300" role="group" aria-label="{{ __('Quantity for :name', ['name' => $line->product->tr('name')]) }}">
                                        <button type="button" wire:click="setQuantity({{ $line->item->id }}, {{ $line->quantity - 1 }})" class="inline-flex h-9 w-9 items-center justify-center rounded-full hover:bg-ink-100" aria-label="{{ __('Decrease quantity') }}"><x-ui.icon name="minus" class="h-4 w-4" /></button>
                                        <span class="w-8 text-center font-semibold" aria-live="polite">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="setQuantity({{ $line->item->id }}, {{ $line->quantity + 1 }})" class="inline-flex h-9 w-9 items-center justify-center rounded-full hover:bg-ink-100" aria-label="{{ __('Increase quantity') }}"><x-ui.icon name="plus" class="h-4 w-4" /></button>
                                    </div>
                                    <p class="font-semibold">{{ \App\Support\Money::format($line->total()) }}</p>
                                </div>
                                <button type="button" wire:click="remove({{ $line->item->id }})" class="mt-2 text-sm text-ink-600 underline underline-offset-2 hover:text-ink-900">{{ __('Remove') }}</button>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="border-t border-ink-100 px-5 py-4">
                    @if ($notice)
                        <p class="mb-3 rounded-xl bg-honey-50 px-3 py-2 text-sm text-honey-800" role="status">{{ $notice }}</p>
                    @endif
                    @if ($summary->couponNotice)
                        <p class="mb-3 rounded-xl bg-honey-50 px-3 py-2 text-sm text-honey-800" role="status">{{ $summary->couponNotice }}</p>
                    @endif

                    <dl class="space-y-1">
                        <div class="flex justify-between"><dt class="text-ink-700">{{ __('Subtotal') }}</dt><dd class="font-semibold">{{ \App\Support\Money::format($summary->subtotal) }}</dd></div>
                        @if ($summary->discount > 0)
                            <div class="flex justify-between text-leaf-700"><dt>{{ __('Discount (:code)', ['code' => $summary->coupon->code]) }}</dt><dd>&minus;{{ \App\Support\Money::format($summary->discount) }}</dd></div>
                        @endif
                    </dl>
                    <p class="mt-1 text-sm text-ink-600">{{ __('Delivery is calculated at checkout.') }}</p>

                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        <x-button variant="secondary" :href="route('cart.index')">{{ __('View cart') }}</x-button>
                        @if ($summary->canCheckout())
                            <x-button :href="route('checkout.create')">{{ __('Checkout') }}</x-button>
                        @else
                            <x-button disabled>{{ __('Checkout') }}</x-button>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    </aside>
</div>
