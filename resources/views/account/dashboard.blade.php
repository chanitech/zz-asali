<x-account.layout :title="__('Hello, :name', ['name' => Str::before(auth()->user()->name, ' ')])">
    <div class="grid gap-4 sm:grid-cols-3">
        @foreach ([[__('Orders'), $orderCount, route('account.orders.index')], [__('Wishlist'), $wishlistCount, route('account.wishlist.index')], [__('Saved addresses'), $addressCount, route('account.addresses.index')]] as [$label, $count, $url])
            <a href="{{ $url }}" class="rounded-3xl bg-white p-6 shadow-card transition hover:-translate-y-0.5 hover:shadow-lift">
                <p class="text-4xl font-semibold">{{ $count }}</p>
                <p class="mt-1 text-ink-700">{{ $label }}</p>
            </a>
        @endforeach
    </div>

    <section class="mt-10" aria-labelledby="recent-heading">
        <div class="flex items-center justify-between">
            <h2 id="recent-heading" class="text-2xl font-semibold">{{ __('Recent orders') }}</h2>
            @if ($orderCount > 3)
                <a href="{{ route('account.orders.index') }}" class="font-medium text-honey-800 hover:underline">{{ __('View all') }}</a>
            @endif
        </div>

        @if ($recentOrders->isEmpty())
            <div class="mt-4 rounded-3xl bg-white p-8 text-center shadow-card">
                <p class="text-lg font-semibold">{{ __('No orders yet') }}</p>
                <p class="mt-1 text-ink-600">{{ __("When you order, you'll follow it here.") }}</p>
                <x-button class="mt-5" :href="route('shop.index')">{{ __('Start shopping') }}</x-button>
            </div>
        @else
            <ul class="mt-4 space-y-3">
                @foreach ($recentOrders as $order)
                    <li><x-account.order-row :order="$order" /></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-account.layout>
