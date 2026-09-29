@props(['name' => null, 'url' => null])

<span {{ $attributes->class('inline-flex items-center gap-2') }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $name ?? '' }}" class="h-9 w-auto shrink-0">
    @else
        <svg class="h-9 w-9 shrink-0" viewBox="0 0 40 40" aria-hidden="true">
            <circle cx="20" cy="20" r="18" fill="#FFFFFF" stroke="#1F5A2A" stroke-width="2" />
            <path d="M13 27c-1-9 4-16 14-18 1 9-4 16-14 18z" fill="#33823D" />
            <path d="M13 27c2-6 6-11 12-14" fill="none" stroke="#163C1F" stroke-width="1.2" stroke-linecap="round" />
            <circle cx="28" cy="12" r="3" fill="#E8A317" />
        </svg>
    @endif
    @if ($name)
        <span class="font-display text-base font-bold leading-none tracking-tight sm:text-xl">{{ $name }}</span>
    @endif
</span>
