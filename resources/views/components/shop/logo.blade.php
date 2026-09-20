@props(['name' => null])

<span {{ $attributes->class('inline-flex items-center gap-2') }}>
    <svg class="h-9 w-9 shrink-0" viewBox="0 0 40 40" aria-hidden="true">
        <path d="M20 2l15.6 9v18L20 38 4.4 29V11L20 2z" fill="#E8A317" />
        <path d="M20 9l9.5 5.5v11L20 31l-9.5-5.5v-11L20 9z" fill="#FFFFFF" />
        <path d="M20 14l5.2 3v6L20 26l-5.2-3v-6l5.2-3z" fill="#1F1F1F" />
    </svg>
    @if ($name)
        <span class="font-display text-base font-bold leading-none tracking-tight sm:text-xl">{{ $name }}</span>
    @endif
</span>
