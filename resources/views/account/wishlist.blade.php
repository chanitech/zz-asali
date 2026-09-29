<x-account.layout :title="__('Your wishlist')">
    @if ($products->isEmpty())
        <div class="rounded-3xl bg-white p-8 text-center shadow-card">
            <p class="text-lg font-semibold">{{ __('Nothing saved yet') }}</p>
            <p class="mt-1 text-ink-600">{{ __('Tap the heart on any product to keep it here.') }}</p>
            <x-button class="mt-5" :href="route('shop.index')">{{ __('Browse the shop') }}</x-button>
        </div>
    @else
        <ul class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3">
            @foreach ($products as $product)
                <li class="flex"><x-product-card :product="$product" class="w-full" /></li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $products->links() }}</div>
    @endif
</x-account.layout>
