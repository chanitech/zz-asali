@props(['rating', 'count' => null])

@php($percent = max(0, min(100, $rating / 5 * 100)))

<span {{ $attributes->class('inline-flex items-center gap-1.5') }}>
    <span class="relative inline-flex" role="img" aria-label="Rated {{ number_format($rating, 1) }} out of 5">
        <span class="flex text-bark-200">
            @for ($i = 0; $i < 5; $i++)
                <x-ui.icon name="star" class="h-4 w-4" />
            @endfor
        </span>
        <span class="absolute inset-y-0 left-0 flex overflow-hidden text-honey-500" style="width: {{ $percent }}%">
            @for ($i = 0; $i < 5; $i++)
                <x-ui.icon name="star" class="h-4 w-4 shrink-0" />
            @endfor
        </span>
    </span>
    @if ($count !== null)
        <span class="text-sm text-bark-600">({{ $count }})</span>
    @endif
</span>
