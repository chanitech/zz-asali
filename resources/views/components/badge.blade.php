@props(['tone' => 'honey'])

@php
    $tones = [
        'honey' => 'bg-honey-100 text-honey-800',
        'leaf' => 'bg-leaf-100 text-leaf-800',
        'ink' => 'bg-ink-100 text-ink-800',
        'red' => 'bg-chili-600 text-white',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold '.$tones[$tone]) }}>{{ $slot }}</span>
