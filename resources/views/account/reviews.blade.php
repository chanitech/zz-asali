<x-account.layout :title="__('My reviews')">
    @if ($reviews->isEmpty())
        <p class="rounded-3xl bg-white p-8 text-center text-ink-600 shadow-card">{{ __("You haven't reviewed anything yet. After an order arrives, you can review it from your order page.") }}</p>
    @else
        <ul class="space-y-4">
            @foreach ($reviews as $review)
                <li class="rounded-3xl bg-white p-6 shadow-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('products.show', $review->product) }}" class="font-semibold hover:text-honey-800">{{ $review->product->tr('name') }}</a>
                        <x-badge :tone="match ($review->status->value) { 'approved' => 'leaf', 'rejected' => 'red', default => 'honey' }">{{ $review->status->getLabel() }}</x-badge>
                    </div>
                    <x-rating-stars :rating="$review->rating" class="mt-2" />
                    @if ($review->title)<p class="mt-2 font-semibold">{{ $review->title }}</p>@endif
                    <p class="mt-1 text-ink-800">{{ $review->body }}</p>
                </li>
            @endforeach
        </ul>
        <div class="mt-8">{{ $reviews->links() }}</div>
    @endif
</x-account.layout>
