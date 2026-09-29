@props(['category'])

<a href="{{ route('categories.show', $category) }}" {{ $attributes->class('group flex flex-col overflow-hidden rounded-3xl bg-white shadow-card transition duration-200 hover:-translate-y-1 hover:shadow-lift') }}>
    <div class="aspect-[4/3] overflow-hidden bg-honey-50">
        <div class="h-full w-full transition duration-300 group-hover:scale-105">
            @if ($photo = $category->getFirstMediaUrl('image', 'card'))
                <img src="{{ $photo }}" alt="" class="h-full w-full object-cover" loading="lazy" decoding="async">
            @else
                <x-product-art :shape="\App\View\Components\ProductArt::shapeForCategory($category->slug)" :seed="$category->slug" />
            @endif
        </div>
    </div>
    <div class="flex items-center justify-between gap-3 p-4">
        <h3 class="text-lg font-semibold leading-snug">{{ $category->tr('name') }}</h3>
        @isset($category->products_count)
            <span class="shrink-0 text-sm text-ink-600">{{ $category->products_count }}</span>
        @endisset
    </div>
</a>
