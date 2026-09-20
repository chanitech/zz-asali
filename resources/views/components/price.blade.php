@props(['amount', 'compareAt' => null])

<span {{ $attributes->class('inline-flex flex-wrap items-baseline gap-x-2') }}>
    <span class="font-semibold text-ink-900">{{ \App\Support\Money::format($amount) }}</span>
    @if ($compareAt && $compareAt > $amount)
        <span class="text-sm text-ink-500 line-through">
            <span class="sr-only">Was</span>{{ \App\Support\Money::format($compareAt) }}
        </span>
    @endif
</span>
