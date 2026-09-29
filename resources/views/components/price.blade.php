@props(['amount', 'compareAt' => null])

<span {{ $attributes->class('inline-flex flex-wrap items-baseline gap-x-2') }}>
    <span class="font-bold text-chili-700">{{ \App\Support\Money::format($amount) }}</span>
    @if ($compareAt && $compareAt > $amount)
        <span class="text-sm text-ink-500 line-through">
            <span class="sr-only">{{ __('Was') }}</span>{{ \App\Support\Money::format($compareAt) }}
        </span>
    @endif
</span>
