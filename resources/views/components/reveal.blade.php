@props(['delay' => 0, 'tag' => 'div', 'effect' => 'up'])

{{-- Animates its content in the first time it scrolls into view. Visible as normal without JavaScript. --}}
@php
    $hidden = [
        'up' => 'opacity-0 translate-y-10',
        'left' => 'opacity-0 -translate-x-12',
        'right' => 'opacity-0 translate-x-12',
        'zoom' => 'opacity-0 scale-90',
        'fade' => 'opacity-0',
    ][$effect];
@endphp

<{{ $tag }} x-data="{ show: false }" x-intersect.once="setTimeout(() => show = true, {{ $delay }})" :class="show ? '' : '{{ $hidden }}'" {{ $attributes->class('transition-all duration-700 ease-out') }}>{{ $slot }}</{{ $tag }}>
