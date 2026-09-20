@php
    $address = $order->shipping_address;
    $cod = $order->payment_method === \App\Enums\PaymentMethod::CashOnDelivery;
@endphp

<x-shop-layout title="Order {{ $order->number }}" :noindex="true">
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <div class="text-center">
            <span class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-leaf-100 text-leaf-700"><x-ui.icon name="check" class="h-8 w-8" /></span>
            <h1 class="mt-5 text-4xl font-semibold sm:text-5xl">Thank you, {{ Str::before($order->customer_name, ' ') }}!</h1>
            <p class="mt-3 text-lg text-ink-700">Your order <span class="font-semibold">{{ $order->number }}</span> is in. We'll contact you on {{ $order->customer_phone }} to confirm delivery.</p>
        </div>

        <section class="mt-10 rounded-3xl bg-white p-6 shadow-card sm:p-8" aria-labelledby="items-heading">
            <h2 id="items-heading" class="text-xl font-semibold">What you ordered</h2>
            <ul class="mt-4 divide-y divide-ink-100">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3">
                        <span><span class="font-semibold">{{ $item->product_name }}</span><span class="block text-sm text-ink-600">{{ $item->variant_label }} × {{ $item->quantity }}</span></span>
                        <span class="font-semibold">{{ \App\Support\Money::format($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="mt-4 space-y-2 border-t border-ink-100 pt-4">
                <div class="flex justify-between"><dt class="text-ink-700">Subtotal</dt><dd>{{ \App\Support\Money::format($order->subtotal) }}</dd></div>
                @if ($order->discount_total > 0)
                    <div class="flex justify-between text-leaf-700"><dt>Discount ({{ $order->coupon_code }})</dt><dd>&minus;{{ \App\Support\Money::format($order->discount_total) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-ink-700">Delivery ({{ $order->shipping_method_name }})</dt><dd>{{ $order->shipping_total === 0 ? 'Free' : \App\Support\Money::format($order->shipping_total) }}</dd></div>
                @if ($order->tax_total > 0)
                    <div class="flex justify-between"><dt class="text-ink-700">Tax</dt><dd>{{ \App\Support\Money::format($order->tax_total) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-ink-100 pt-3 text-xl font-semibold"><dt>Total</dt><dd>{{ \App\Support\Money::format($order->total) }}</dd></div>
            </dl>
        </section>

        <div class="mt-6 grid gap-6 sm:grid-cols-2">
            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="delivery-heading">
                <h2 id="delivery-heading" class="text-lg font-semibold">Delivering to</h2>
                <address class="mt-3 not-italic text-ink-700">
                    {{ $address['recipient_name'] }}<br>
                    {{ $address['line1'] }}<br>
                    @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                    {{ $address['city'] }}, {{ $address['region'] }}<br>
                    {{ $address['phone'] }}
                </address>
            </section>
            <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="payment-heading">
                <h2 id="payment-heading" class="text-lg font-semibold">Payment</h2>
                <p class="mt-3 text-ink-700">
                    @if ($cod)
                        Cash on delivery. Please have <span class="font-semibold">{{ \App\Support\Money::format($order->total) }}</span> ready when your order arrives.
                    @else
                        {{ $order->payment_method?->getLabel() }}
                    @endif
                </p>
            </section>
        </div>

        @if ($order->notes)
            <p class="mt-6 rounded-2xl bg-mist px-4 py-3 text-ink-700"><span class="font-semibold">Your note:</span> {{ $order->notes }}</p>
        @endif

        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <x-button size="lg" :href="route('shop.index')">Continue shopping</x-button>
            <x-button size="lg" variant="secondary" :href="route('home')">Back to home</x-button>
        </div>
    </div>
</x-shop-layout>
