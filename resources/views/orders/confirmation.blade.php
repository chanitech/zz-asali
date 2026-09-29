@php
    $address = $order->shipping_address;
    $method = $order->payment_method;
    $paid = $order->isPaid();
    $cancelled = $order->status === \App\Enums\OrderStatus::Cancelled;
    $awaiting = ! $paid && ! $cancelled && $method?->isPrepaid();
    $instructions = $payment?->payload['instructions'] ?? null;
@endphp

<x-shop-layout :title="__('Order :number', ['number' => $order->number])" :noindex="true">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div class="text-center">
            <span @class(['inline-flex h-16 w-16 items-center justify-center rounded-full', 'bg-leaf-100 text-leaf-700' => ! $cancelled && ! $awaiting, 'bg-honey-100 text-honey-800' => $awaiting, 'bg-ink-100 text-ink-700' => $cancelled])>
                <x-ui.icon :name="$cancelled ? 'close' : ($awaiting ? 'clock' : 'check')" class="h-8 w-8" />
            </span>

            @if ($cancelled)
                <h1 class="mt-5 text-4xl font-semibold sm:text-5xl">{{ __('This order was cancelled') }}</h1>
                <p class="mt-3 text-lg text-ink-700">{!! __('Order :number is no longer active.', ['number' => '<span class="font-semibold">'.e($order->number).'</span>']) !!}</p>
            @elseif ($awaiting)
                <h1 class="mt-5 text-4xl font-semibold sm:text-5xl">{{ __('Almost there, :name!', ['name' => Str::before($order->customer_name, ' ')]) }}</h1>
                <p class="mt-3 text-lg text-ink-700">{!! __('Order :number is reserved. It is confirmed once we receive your payment.', ['number' => '<span class="font-semibold">'.e($order->number).'</span>']) !!}</p>
            @else
                <h1 class="mt-5 text-4xl font-semibold sm:text-5xl">{{ __('Thank you, :name!', ['name' => Str::before($order->customer_name, ' ')]) }}</h1>
                <p class="mt-3 text-lg text-ink-700">{!! __("Your order :number is in. We'll contact you on :phone to confirm delivery.", ['number' => '<span class="font-semibold">'.e($order->number).'</span>', 'phone' => e($order->customer_phone)]) !!}</p>
            @endif
        </div>

        @if (session('payment_error'))
            <p class="mt-8 rounded-2xl bg-chili-50 px-4 py-3 font-medium text-chili-800" role="alert">{{ session('payment_error') }}</p>
        @endif
        @error('method')
            <p class="mt-8 rounded-2xl bg-chili-50 px-4 py-3 font-medium text-chili-800" role="alert">{{ $message }}</p>
        @enderror

        @if ($paid)
            <p class="mt-8 flex items-center justify-center gap-2 rounded-2xl bg-leaf-50 px-4 py-3 font-medium text-leaf-800" role="status">
                <x-ui.icon name="check" class="h-5 w-5" /> {{ __('Payment received. Thank you!') }}
            </p>
        @endif

        @if ($awaiting)
            <section class="mt-8 rounded-3xl bg-white p-6 shadow-card sm:p-8" aria-labelledby="pay-heading">
                <h2 id="pay-heading" class="text-xl font-semibold">{{ __('Payment') }}</h2>

                @if ($instructions)
                    <p class="mt-3 rounded-2xl bg-honey-50 px-4 py-3 text-ink-800">{{ $instructions }}</p>
                @endif

                @if ($order->expires_at)
                    <p class="mt-3 text-sm text-ink-600">{{ __("We'll hold your items until :time.", ['time' => $order->expires_at->timezone(config('app.timezone'))->translatedFormat('j M, H:i')]) }}</p>
                @endif

                @if (count($retryMethods))
                    <form method="POST" action="{{ route('orders.payments.store', $order) }}" class="mt-5 space-y-3">
                        @csrf
                        <fieldset class="space-y-3">
                            <legend class="text-sm font-semibold text-ink-800">{{ $payment?->status === \App\Enums\PaymentStatus::Failed ? __('Try again with') : __('Pay now with') }}</legend>
                            @foreach ($retryMethods as $option)
                                <label class="flex cursor-pointer items-center gap-4 rounded-2xl p-4 ring-1 ring-inset ring-ink-300 has-[:checked]:bg-honey-50 has-[:checked]:ring-2 has-[:checked]:ring-honey-700">
                                    <input type="radio" name="method" value="{{ $option->value }}" @checked($option === $method || ($loop->first && ! in_array($method, $retryMethods, true))) class="h-5 w-5 border-ink-400 text-honey-700 focus:ring-honey-700">
                                    <span><span class="block font-semibold">{{ $option->getLabel() }}</span><span class="block text-sm text-ink-600">{{ $option->description() }}</span></span>
                                </label>
                            @endforeach
                        </fieldset>
                        <div class="flex flex-wrap gap-3">
                            <x-button type="submit" size="lg">{{ __('Pay :amount', ['amount' => \App\Support\Money::format($order->total)]) }}</x-button>
                            <x-button variant="secondary" size="lg" :href="route('orders.confirmation', ['order' => $order, 'return' => 1])">{{ __("I've already paid") }}</x-button>
                        </div>
                    </form>
                @endif
            </section>
        @endif

        <section class="mt-8 rounded-3xl bg-white p-6 shadow-card sm:p-8" aria-labelledby="items-heading">
            <h2 id="items-heading" class="text-xl font-semibold">{{ __('What you ordered') }}</h2>
            <ul class="mt-4 divide-y divide-ink-100">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <span><span class="font-semibold">{{ $item->product_name }}</span><span class="block text-sm text-ink-600">{{ $item->variant_label }} × {{ $item->quantity }}</span></span>
                        <span class="font-semibold">{{ \App\Support\Money::format($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-2 border-t border-ink-100 pt-4">
                <div class="flex justify-between"><dt class="text-ink-700">{{ __('Subtotal') }}</dt><dd>{{ \App\Support\Money::format($order->subtotal) }}</dd></div>
                @if ($order->discount_total > 0)
                    <div class="flex justify-between text-leaf-700"><dt>{{ __('Discount (:code)', ['code' => $order->coupon_code]) }}</dt><dd>&minus;{{ \App\Support\Money::format($order->discount_total) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-ink-700">{{ __('Delivery (:method)', ['method' => $order->shipping_method_name]) }}</dt><dd>{{ $order->shipping_total === 0 ? __('Free') : \App\Support\Money::format($order->shipping_total) }}</dd></div>
                @if ($order->tax_total > 0)
                    <div class="flex justify-between"><dt class="text-ink-700">{{ __('Tax') }}</dt><dd>{{ \App\Support\Money::format($order->tax_total) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-ink-100 pt-3 text-xl font-semibold"><dt>{{ __('Total') }}</dt><dd>{{ \App\Support\Money::format($order->total) }}</dd></div>
            </dl>
        </section>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="delivery-heading">
                <h2 id="delivery-heading" class="text-lg font-semibold">{{ __('Delivering to') }}</h2>
                <address class="mt-3 not-italic text-ink-700">
                    {{ $address['recipient_name'] }}<br>
                    {{ $address['line1'] }}<br>
                    @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                    {{ $address['city'] }}, {{ $address['region'] }}<br>
                    {{ $address['phone'] }}
                </address>
            </section>
            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="payment-summary-heading">
                <h2 id="payment-summary-heading" class="text-lg font-semibold">{{ __('Payment') }}</h2>
                <p class="mt-3 text-ink-700">
                    @if ($method === \App\Enums\PaymentMethod::CashOnDelivery && ! $paid)
                        {!! __('Cash on delivery. Please have :amount ready when your order arrives.', ['amount' => '<span class="font-semibold">'.e(\App\Support\Money::format($order->total)).'</span>']) !!}
                    @elseif ($paid)
                        {{ __(':method: paid', ['method' => $method?->getLabel()]) }}
                    @else
                        {{ __(':method: waiting for payment', ['method' => $method?->getLabel()]) }}
                    @endif
                </p>
            </section>
        </div>

        @if ($order->notes)
            <p class="mt-6 rounded-2xl bg-mist px-4 py-3 text-ink-700"><span class="font-semibold">{{ __('Your note:') }}</span> {{ $order->notes }}</p>
        @endif

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <x-button size="lg" :href="route('shop.index')">{{ __('Continue shopping') }}</x-button>
            <x-button size="lg" variant="secondary" :href="route('home')">{{ __('Back to home') }}</x-button>
        </div>
    </div>
</x-shop-layout>
