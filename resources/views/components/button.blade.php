@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $variants = [
        'primary' => 'bg-honey-500 text-ink-900 hover:bg-honey-400 shadow-sm',
        'secondary' => 'bg-white text-ink-800 ring-1 ring-inset ring-ink-200 hover:bg-mist',
        'dark' => 'bg-ink-800 text-white hover:bg-ink-900',
        'ghost' => 'text-ink-800 hover:bg-ink-100',
    ];

    $sizes = [
        'sm' => 'min-h-10 px-4 text-sm',
        'md' => 'min-h-12 px-6 text-base',
        'lg' => 'min-h-14 px-8 text-lg',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-colors disabled:pointer-events-none disabled:opacity-50 '
        .$variants[$variant].' '.$sizes[$size];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
