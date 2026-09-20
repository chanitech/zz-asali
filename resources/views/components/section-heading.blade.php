@props(['eyebrow' => null, 'title', 'subtitle' => null, 'align' => 'center', 'id' => null])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="text-sm font-semibold uppercase tracking-widest text-honey-700">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="mt-2 text-3xl font-semibold sm:text-4xl">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-lg text-bark-600">{{ $subtitle }}</p>
    @endif
</div>
