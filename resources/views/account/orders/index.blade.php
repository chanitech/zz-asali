<x-account.layout :title="__('Your orders')">
    @if ($orders->isEmpty())
        <div class="rounded-3xl bg-white p-8 text-center shadow-card">
            <p class="text-lg font-semibold">{{ __('No orders yet') }}</p>
            <x-button class="mt-5" :href="route('shop.index')">{{ __('Start shopping') }}</x-button>
        </div>
    @else
        <ul class="space-y-3">
            @foreach ($orders as $order)
                <li><x-account.order-row :order="$order" /></li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $orders->links() }}</div>
    @endif
</x-account.layout>
