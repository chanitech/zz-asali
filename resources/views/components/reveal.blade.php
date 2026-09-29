@props(['delay' => 0, 'tag' => 'div'])

@switch($tag)
    @case('li')
        <li x-data="{ show: false }" x-intersect.once="setTimeout(() => show = true, {{ $delay }})" :class="show ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'" {{ $attributes->class('transition-all duration-700 ease-out') }}>{{ $slot }}</li>
        @break

    @case('dl')
        <dl x-data="{ show: false }" x-intersect.once="setTimeout(() => show = true, {{ $delay }})" :class="show ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'" {{ $attributes->class('transition-all duration-700 ease-out') }}>{{ $slot }}</dl>
        @break

    @default
        <div x-data="{ show: false }" x-intersect.once="setTimeout(() => show = true, {{ $delay }})" :class="show ? 'opacity-100 translate-y-0' : 'opacity-0 translate-y-6'" {{ $attributes->class('transition-all duration-700 ease-out') }}>{{ $slot }}</div>
@endswitch
