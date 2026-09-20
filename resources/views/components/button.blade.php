@props([
    'href' => null,
    'variant' => 'primary',
    'size' => 'md',
])

@php
    $variants = [
        'primary' => 'bg-honey-500 text-bark-900 hover:bg-honey-400 shadow-sm',
        'secondary' => 'bg-white text-bark-800 ring-1 ring-inset ring-bark-200 hover:bg-cream-100',
        'dark' => 'bg-bark-800 text-white hover:bg-bark-900',
        'ghost' => 'text-bark-800 hover:bg-bark-100',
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
