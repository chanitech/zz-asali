@props(['tone' => 'honey'])

@php
    $tones = [
        'honey' => 'bg-honey-100 text-honey-800',
        'leaf' => 'bg-leaf-100 text-leaf-800',
        'bark' => 'bg-bark-100 text-bark-800',
        'red' => 'bg-red-100 text-red-800',
    ];
@endphp

<span {{ $attributes->class('inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold '.$tones[$tone]) }}>{{ $slot }}</span>
