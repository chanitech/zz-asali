@php
    $address = $order->shipping_address;
    $awaitingPayment = ! $order->isPaid() && $order->status === \App\Enums\OrderStatus::Pending && $order->payment_method?->isPrepaid();
@endphp

<x-account.layout :title="__('Order :number', ['number' => $order->number])">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-ink-700">{{ __('Placed :date', ['date' => $order->placed_at?->translatedFormat('j M Y, H:i')]) }}</p>
        <x-account.status :status="$order->status" />
    </div>

    @if ($awaitingPayment)
        <p class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-honey-50 px-4 py-3 text-honey-800">
            <span class="font-medium">{{ __('This order is waiting for your payment.') }}</span>
            <x-button size="sm" :href="route('orders.confirmation', $order)">{{ __('Complete payment') }}</x-button>
        </p>
    @endif

    <div class="mt-6 flex flex-wrap gap-3">
        <x-button variant="secondary" size="sm" :href="route('account.orders.invoice', $order)">{{ __('Download invoice (PDF)') }}</x-button>
        <form method="POST" action="{{ route('account.orders.reorder', $order) }}">@csrf<x-button type="submit" variant="secondary" size="sm">{{ __('Order again') }}</x-button></form>
        @if ($canCancel)
            <form method="POST" action="{{ route('account.orders.cancellation.store', $order) }}" x-data @submit="if (! confirm(@js(__('Cancel this order?')))) $event.preventDefault()">
                @csrf<x-button type="submit" variant="ghost" size="sm">{{ __('Cancel order') }}</x-button>
            </form>
        @endif
    </div>

    <section class="mt-8 rounded-3xl bg-white p-6 shadow-card" aria-labelledby="items-heading">
        <h2 id="items-heading" class="text-xl font-semibold">{{ __('Items') }}</h2>
        <ul class="mt-4 divide-y divide-ink-100">
            @foreach ($order->items as $item)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                    <span>
                        <span class="font-semibold">{{ $item->product_name }}</span>
                        <span class="block text-sm text-ink-600">{{ $item->variant_label }} × {{ $item->quantity }}</span>
                        @if ($received && $item->product_id)
                            @if ($reviewed->has($item->product_id))
                                <span class="mt-1 block text-sm text-ink-600">{{ __('Reviewed (:status)', ['status' => $reviewed[$item->product_id]->getLabel()]) }}</span>
                            @else
                                <a href="{{ route('products.reviews.create', $item->product) }}" class="mt-1 inline-block text-sm font-medium text-honey-800 underline underline-offset-2">{{ __('Write a review') }}</a>
                            @endif
                        @endif
                    </span>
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
                {{ $address['recipient_name'] }}<br>{{ $address['line1'] }}<br>
                @if (! empty($address['line2'])){{ $address['line2'] }}<br>@endif
                {{ $address['city'] }}, {{ $address['region'] }}<br>{{ $address['phone'] }}
            </address>
        </section>
        <section class="rounded-3xl bg-white p-6 shadow-card" aria-labelledby="payment-heading">
            <h2 id="payment-heading" class="text-lg font-semibold">{{ __('Payment') }}</h2>
            <p class="mt-3 text-ink-700">{{ $order->payment_method?->getLabel() }} · {{ $order->payment_status->getLabel() }}</p>
            @if ($order->paid_at)<p class="text-sm text-ink-600">{{ __('Paid :date', ['date' => $order->paid_at->translatedFormat('j M Y, H:i')]) }}</p>@endif
        </section>
    </div>

    <section class="mt-6 rounded-3xl bg-white p-6 shadow-card" aria-labelledby="timeline-heading">
        <h2 id="timeline-heading" class="text-lg font-semibold">{{ __('Progress') }}</h2>
        <ol class="mt-4 space-y-3">
            @foreach ($order->statusHistory as $step)
                <li class="flex gap-3">
                    <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-honey-500" aria-hidden="true"></span>
                    <span>
                        <span class="font-medium">{{ $step->to_status->getLabel() }}</span>
                        <span class="text-sm text-ink-600"> · {{ $step->created_at->translatedFormat('j M Y, H:i') }}</span>
                        @if ($step->note)<span class="block text-sm text-ink-700">{{ __($step->note) }}</span>@endif
                    </span>
                </li>
            @endforeach
        </ol>
    </section>
</x-account.layout>
