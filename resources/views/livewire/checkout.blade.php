@php
    $summary = $this->summary;
    $totals = $this->totals;
    $methods = $this->shippingMethods;
@endphp

<div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
    <h1 class="text-4xl font-semibold sm:text-5xl">{{ __('Checkout') }}</h1>

    @guest
        <p class="mt-3 text-ink-700">{!! __('Have an account? :link and your cart comes with you. Or just continue as a guest.', ['link' => '<a href="'.e(route('login')).'" class="font-semibold text-honey-800 underline underline-offset-2">'.e(__('Sign in')).'</a>']) !!}</p>
    @endguest

    @foreach ($changes as $change)
        <p class="mt-4 rounded-2xl bg-honey-50 px-4 py-3 text-honey-800" role="status">{{ $change }}</p>
    @endforeach
    @error('checkout')
        <p class="mt-4 rounded-2xl bg-chili-50 px-4 py-3 font-medium text-chili-800" role="alert">{{ $message }}</p>
    @enderror

    <form wire:submit="placeOrder" class="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_24rem] lg:gap-12" novalidate>
        <div class="space-y-8">
            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="contact-heading">
                <h2 id="contact-heading" class="text-xl font-semibold">{{ __('Contact') }}</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="name" :label="__('Full name')" autocomplete="name" required class="sm:col-span-2" />
                    <x-ui.field name="email" :label="__('Email')" type="email" autocomplete="email" required />
                    <x-ui.field name="phone" :label="__('Phone')" type="tel" autocomplete="tel" inputmode="tel" required />
                </div>
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="address-heading">
                <h2 id="address-heading" class="text-xl font-semibold">{{ __('Delivery address') }}</h2>

                @if ($this->addresses->isNotEmpty())
                    <div class="mt-5">
                        <label for="addressId" class="block text-sm font-semibold text-ink-800">{{ __('Saved addresses') }}</label>
                        <select id="addressId" wire:model.live="addressId" class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700">
                            @foreach ($this->addresses as $address)
                                <option value="{{ $address->id }}">{{ $address->label ?: $address->line1 }}: {{ $address->line1 }}, {{ $address->city }}</option>
                            @endforeach
                            <option value="">{{ __('Use a new address') }}</option>
                        </select>
                    </div>
                @endif

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-ui.field name="line1" :label="__('Street address')" autocomplete="address-line1" required class="sm:col-span-2" />
                    <x-ui.field name="line2" :label="__('Apartment, landmark or extra details')" autocomplete="address-line2" class="sm:col-span-2" />
                    <x-ui.field name="city" :label="__('City or town')" autocomplete="address-level2" required />
                    <div>
                        <label for="region" class="block text-sm font-semibold text-ink-800">{{ __('Region') }}</label>
                        <select id="region" wire:model.live="region" aria-required="true" @error('region') aria-invalid="true" aria-describedby="region-error" @enderror
                                class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700">
                            <option value="">{{ __('Choose your region') }}</option>
                            @foreach (config('shop.regions') as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                        @error('region')
                            <p id="region-error" class="mt-1.5 text-sm text-chili-800" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.field name="postalCode" :label="__('Postal code')" autocomplete="postal-code" />
                </div>

                @auth
                    @if (! $addressId)
                        <label class="mt-5 flex min-h-10 cursor-pointer items-center gap-3">
                            <input type="checkbox" wire:model="saveAddress" class="h-5 w-5 rounded border-ink-400 text-honey-600 focus:ring-honey-700">
                            {{ __('Save this address for next time') }}
                        </label>
                    @endif
                @endauth
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="delivery-heading">
                <h2 id="delivery-heading" class="text-xl font-semibold">{{ __('Delivery method') }}</h2>

                @if ($region === '')
                    <p class="mt-4 text-ink-600">{{ __('Choose your region above to see delivery options.') }}</p>
                @elseif ($methods->isEmpty())
                    <p class="mt-4 font-medium text-chili-800" role="alert">{{ __("We can't deliver to :region yet. Please contact us and we'll help.", ['region' => $region]) }}</p>
                @else
                    <fieldset class="mt-4 space-y-3" @error('shippingMethodId') aria-invalid="true" @enderror>
                        <legend class="sr-only">{{ __('Delivery method') }}</legend>
                        @foreach ($methods as $method)
                            <label wire:key="method-{{ $method->id }}" class="flex cursor-pointer items-center gap-4 rounded-2xl p-4 ring-1 ring-inset ring-ink-300 has-[:checked]:bg-honey-50 has-[:checked]:ring-2 has-[:checked]:ring-honey-700">
                                <input type="radio" wire:model.live="shippingMethodId" value="{{ $method->id }}" class="h-5 w-5 border-ink-400 text-honey-700 focus:ring-honey-700">
                                <span class="flex-1">
                                    <span class="block font-semibold">{{ $method->tr('name') }}</span>
                                    @if ($method->delivery_estimate)
                                        <span class="block text-sm text-ink-600">{{ $method->tr('delivery_estimate') }}</span>
                                    @endif
                                </span>
                                <span class="font-semibold">
                                    @php($cost = $method->costFor($summary->discountedSubtotal()))
                                    {{ $cost === 0 ? __('Free') : \App\Support\Money::format($cost) }}
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('shippingMethodId')
                        <p class="mt-2 text-sm text-chili-800" role="alert">{{ $message }}</p>
                    @enderror
                @endif
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="payment-heading">
                <h2 id="payment-heading" class="text-xl font-semibold">{{ __('Payment') }}</h2>
                @if (count($this->paymentMethods) === 0)
                    <p class="mt-4 font-medium text-chili-800" role="alert">{{ __("We can't take payments right now. Please contact us to place your order.") }}</p>
                @else
                    <fieldset class="mt-4 space-y-3">
                        <legend class="sr-only">{{ __('Payment method') }}</legend>
                        @foreach ($this->paymentMethods as $method)
                            <label wire:key="payment-{{ $method->value }}" class="flex cursor-pointer items-center gap-4 rounded-2xl p-4 ring-1 ring-inset ring-ink-300 has-[:checked]:bg-honey-50 has-[:checked]:ring-2 has-[:checked]:ring-honey-700">
                                <input type="radio" wire:model="paymentMethod" value="{{ $method->value }}" class="h-5 w-5 border-ink-400 text-honey-700 focus:ring-honey-700">
                                <span class="flex-1">
                                    <span class="block font-semibold">{{ $method->getLabel() }}</span>
                                    <span class="block text-sm text-ink-600">{{ $method->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('paymentMethod')
                        <p class="mt-2 text-sm text-chili-800" role="alert">{{ $message }}</p>
                    @enderror
                @endif
            </section>

            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="notes-heading">
                <h2 id="notes-heading" class="text-xl font-semibold">{{ __('Order notes') }}</h2>
                <label for="notes" class="sr-only">{{ __('Notes for your order') }}</label>
                <textarea id="notes" wire:model="notes" rows="3" maxlength="500" placeholder="{{ __('Delivery instructions, gift message…') }}"
                          class="mt-4 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700"></textarea>
                @error('notes')
                    <p class="mt-1.5 text-sm text-chili-800" role="alert">{{ $message }}</p>
                @enderror
            </section>
        </div>

        <aside class="h-fit rounded-3xl bg-white p-6 shadow-card lg:sticky lg:top-32" aria-labelledby="summary-heading">
            <h2 id="summary-heading" class="text-xl font-semibold">{{ __('Order summary') }}</h2>

            <ul class="mt-4 divide-y divide-ink-100">
                @foreach ($summary->lines as $line)
                    <li wire:key="summary-line-{{ $line->item->id }}" class="flex gap-3 py-3">
                        <span class="relative h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-honey-50">
                            <x-product-image :product="$line->product" conversion="thumb" sizes="56px" />
                        </span>
                        <span class="min-w-0 flex-1 text-sm">
                            <span class="block font-semibold leading-snug">{{ $line->product->tr('name') }}</span>
                            <span class="text-ink-600">{{ $line->variant->tr('label') }} × {{ $line->quantity }}</span>
                        </span>
                        <span class="text-sm font-semibold">{{ \App\Support\Money::format($line->total()) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-2 border-t border-ink-100 pt-4">
                <div class="flex justify-between"><dt class="text-ink-700">{{ __('Subtotal') }}</dt><dd>{{ \App\Support\Money::format($summary->subtotal) }}</dd></div>
                @if ($summary->discount > 0)
                    <div class="flex justify-between text-leaf-700"><dt>{{ __('Discount (:code)', ['code' => $summary->coupon->code]) }}</dt><dd>&minus;{{ \App\Support\Money::format($summary->discount) }}</dd></div>
                @endif
                <div class="flex justify-between">
                    <dt class="text-ink-700">{{ __('Delivery') }}</dt>
                    <dd>
                        @if ($totals === null)
                            <span class="text-ink-600">{{ __('Choose a method') }}</span>
                        @else
                            {{ $totals->shipping === 0 ? __('Free') : \App\Support\Money::format($totals->shipping) }}
                        @endif
                    </dd>
                </div>
                @if ($totals && $totals->tax > 0)
                    <div class="flex justify-between"><dt class="text-ink-700">{{ __('Tax') }}</dt><dd>{{ \App\Support\Money::format($totals->tax) }}</dd></div>
                @endif
            </dl>

            <p class="mt-4 flex justify-between border-t border-ink-100 pt-4 text-xl font-semibold">
                <span>{{ __('Total') }}</span>
                <span>{{ $totals ? \App\Support\Money::format($totals->total()) : \App\Support\Money::format($summary->discountedSubtotal()) }}</span>
            </p>

            <x-button type="submit" size="lg" class="mt-6 w-full" wire:loading.attr="disabled" wire:target="placeOrder" :disabled="count($this->paymentMethods) === 0">
                <span wire:loading.remove wire:target="placeOrder">{{ __('Place order') }}</span>
                <span wire:loading wire:target="placeOrder">{{ __('Placing your order…') }}</span>
            </x-button>
            <p class="mt-3 text-center text-sm text-ink-600">{!! __('By placing your order you agree to our :terms.', ['terms' => '<a href="'.e(route('pages.show', 'terms-and-conditions')).'" class="underline underline-offset-2">'.e(__('terms')).'</a>']) !!}</p>
        </aside>
    </form>
</div>
