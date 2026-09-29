@props(['order'])

<a href="{{ route('account.orders.show', $order) }}" class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2 rounded-3xl bg-white p-5 shadow-card transition hover:-translate-y-0.5 hover:shadow-lift">
    <span>
        <span class="block text-lg font-semibold">{{ $order->number }}</span>
        <span class="text-sm text-ink-600">{{ $order->placed_at?->translatedFormat('j M Y') }} · {{ trans_choice(':count item|:count items', $order->items_count) }}</span>
    </span>
    <span class="flex items-center gap-4">
        <x-account.status :status="$order->status" />
        <span class="font-semibold">{{ \App\Support\Money::format($order->total) }}</span>
    </span>
</a>
