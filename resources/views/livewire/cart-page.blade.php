@php
    $summary = $this->summary;
    $free = $this->freeDelivery;
    $toFree = $free ? max(0, $free->free_over - $summary->discountedSubtotal()) : null;
    $progress = $free ? min(100, (int) floor($summary->discountedSubtotal() / $free->free_over * 100)) : 0;
@endphp

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-4xl font-semibold sm:text-5xl">{{ __('Your cart') }}</h1>

    @foreach ($changes as $change)
        <p class="mt-4 rounded-2xl bg-honey-50 px-4 py-3 text-honey-800" role="status">{{ $change }}</p>
    @endforeach
    @if ($summary->couponNotice)
        <p class="mt-4 rounded-2xl bg-honey-50 px-4 py-3 text-honey-800" role="status">{{ $summary->couponNotice }}</p>
    @endif

    @if ($summary->isEmpty())
        <div class="mt-10 rounded-3xl bg-white p-10 text-center shadow-card">
            <x-ui.icon name="bag" class="mx-auto h-12 w-12 text-honey-600" />
            <h2 class="mt-4 text-2xl font-semibold">{{ __('Your cart is empty') }}</h2>
            <p class="mt-2 text-ink-600">{{ __('Find something sweet to fill it.') }}</p>
            <x-button class="mt-6" size="lg" :href="route('shop.index')">{{ __('Start shopping') }}</x-button>
        </div>
    @else
        <div class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-12">
            <section aria-label="{{ __('Items in your cart') }}" class="min-w-0">
                @if ($free)
                    <div class="mb-6 rounded-2xl bg-white p-4 shadow-card">
                        <p class="flex items-center gap-2 font-medium">
                            <x-ui.icon name="truck" class="h-5 w-5 text-honey-700" />
                            @if ($toFree > 0)
                                {{ __('Add :amount more for free :method in :zone', ['amount' => \App\Support\Money::format($toFree), 'method' => Str::lower($free->tr('name')), 'zone' => $free->zone->tr('name')]) }}
                            @else
                                {{ __("You've unlocked free :method in :zone", ['method' => Str::lower($free->tr('name')), 'zone' => $free->zone->tr('name')]) }}
                            @endif
                        </p>
                        <div class="mt-3 h-2 overflow-hidden rounded-full bg-ink-100" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress }}" aria-label="{{ __('Progress to free delivery') }}">
                            <div class="h-full rounded-full bg-honey-500 transition-all" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>
                @endif

                <ul class="divide-y divide-ink-100 rounded-3xl bg-white px-4 shadow-card sm:px-6">
                    @foreach ($summary->lines as $line)
                        <li wire:key="line-{{ $line->item->id }}" class="flex gap-4 py-5 sm:gap-6">
                            <a href="{{ route('products.show', $line->product) }}" class="h-24 w-24 shrink-0 overflow-hidden rounded-2xl bg-honey-50 sm:h-28 sm:w-28">
                                <x-product-image :product="$line->product" conversion="thumb" sizes="112px" />
                            </a>
                            <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:justify-between">
                                <div class="min-w-0">
                                    <a href="{{ route('products.show', $line->product) }}" class="text-lg font-semibold leading-snug hover:text-honey-800">{{ $line->product->tr('name') }}</a>
                                    <p class="text-ink-600">{{ $line->variant->tr('label') }}</p>
                                    <p class="mt-1"><x-price :amount="$line->unitPrice" /> <span class="text-sm text-ink-600">{{ __('each') }}</span></p>
                                    @if ($line->issue)
                                        <p class="mt-1 font-medium text-chili-800" role="alert">{{ $line->issue->label($line->variant) }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 sm:flex-col sm:items-end">
                                    <div class="inline-flex items-center rounded-full ring-1 ring-inset ring-ink-300" role="group" aria-label="{{ __('Quantity for :name', ['name' => $line->product->tr('name')]) }}">
                                        <button type="button" wire:click="setQuantity({{ $line->item->id }}, {{ $line->quantity - 1 }})" class="inline-flex h-11 w-11 items-center justify-center rounded-full hover:bg-ink-100" aria-label="{{ __('Decrease quantity') }}"><x-ui.icon name="minus" class="h-5 w-5" /></button>
                                        <span class="w-10 text-center text-lg font-semibold" aria-live="polite">{{ $line->quantity }}</span>
                                        <button type="button" wire:click="setQuantity({{ $line->item->id }}, {{ $line->quantity + 1 }})" class="inline-flex h-11 w-11 items-center justify-center rounded-full hover:bg-ink-100" aria-label="{{ __('Increase quantity') }}"><x-ui.icon name="plus" class="h-5 w-5" /></button>
                                    </div>
                                    <p class="text-lg font-semibold">{{ \App\Support\Money::format($line->total()) }}</p>
                                    <button type="button" wire:click="remove({{ $line->item->id }})" class="basis-full text-left text-sm text-ink-600 underline underline-offset-2 hover:text-ink-900 sm:basis-auto sm:text-right">{{ __('Remove') }}<span class="sr-only"> {{ $line->product->tr('name') }}</span></button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($notice)
                    <p class="mt-4 rounded-2xl bg-honey-50 px-4 py-3 text-honey-800" role="status">{{ $notice }}</p>
                @endif

                <a href="{{ route('shop.index') }}" class="mt-6 inline-flex items-center gap-2 font-medium text-honey-800 hover:underline">&larr; {{ __('Continue shopping') }}</a>
            </section>

            <aside class="h-fit min-w-0 rounded-3xl bg-white p-6 shadow-card lg:sticky lg:top-32" aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="text-xl font-semibold">{{ __('Order summary') }}</h2>

                <form wire:submit="applyCoupon" class="mt-5" novalidate>
                    <label for="coupon" class="text-sm font-semibold uppercase tracking-widest text-ink-600">{{ __('Discount code') }}</label>
                    @if ($summary->coupon)
                        <p class="mt-2 flex items-center justify-between rounded-xl bg-leaf-50 px-4 py-3 font-medium text-leaf-800">
                            <span>{{ __(':code applied', ['code' => $summary->coupon->code]) }}</span>
                            <button type="button" wire:click="removeCoupon" class="text-sm underline underline-offset-2">{{ __('Remove') }}</button>
                        </p>
                    @else
                        <div class="mt-2 flex gap-2">
                            <input id="coupon" type="text" wire:model="code" autocomplete="off" @error('code') aria-invalid="true" aria-describedby="coupon-error" @enderror
                                   class="min-w-0 flex-1 rounded-full border-ink-400 uppercase placeholder:normal-case focus:border-honey-700 focus:ring-honey-700" placeholder="{{ __('Enter code') }}">
                            <x-button type="submit" variant="dark" size="sm">{{ __('Apply') }}</x-button>
                        </div>
                        @error('code')
                            <p id="coupon-error" class="mt-2 text-sm text-chili-800" role="alert">{{ $message }}</p>
                        @enderror
                    @endif
                </form>

                <dl class="mt-6 space-y-2 border-t border-ink-100 pt-6">
                    <div class="flex justify-between"><dt class="text-ink-700">{{ trans_choice('Subtotal (:count item)|Subtotal (:count items)', $summary->itemCount()) }}</dt><dd class="font-semibold">{{ \App\Support\Money::format($summary->subtotal) }}</dd></div>
                    @if ($summary->discount > 0)
                        <div class="flex justify-between text-leaf-700"><dt>{{ __('Discount') }}</dt><dd>&minus;{{ \App\Support\Money::format($summary->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between text-ink-600"><dt>{{ __('Delivery') }}</dt><dd>{{ __('Calculated at checkout') }}</dd></div>
                </dl>

                <p class="mt-4 flex justify-between border-t border-ink-100 pt-4 text-lg font-semibold">
                    <span>{{ __('Total before delivery') }}</span>
                    <span>{{ \App\Support\Money::format($summary->discountedSubtotal()) }}</span>
                </p>

                @if ($summary->canCheckout())
                    <x-button size="lg" class="mt-6 w-full" :href="route('checkout.create')">{{ __('Proceed to checkout') }}</x-button>
                @else
                    <x-button size="lg" class="mt-6 w-full" disabled>{{ __('Proceed to checkout') }}</x-button>
                    <p class="mt-2 text-sm text-chili-800" role="alert">{{ __('Fix the items marked above to continue.') }}</p>
                @endif
            </aside>
        </div>
    @endif
</div>
