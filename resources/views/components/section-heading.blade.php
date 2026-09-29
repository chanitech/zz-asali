@props(['eyebrow' => null, 'title', 'subtitle' => null, 'align' => 'center', 'id' => null])

<div {{ $attributes->class(['max-w-2xl', 'mx-auto text-center' => $align === 'center']) }}>
    @if ($eyebrow)
        <p class="inline-flex items-center rounded-full bg-leaf-700 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-white shadow-sm">{{ $eyebrow }}</p>
    @endif
    <h2 @if ($id) id="{{ $id }}" @endif class="mt-4 text-3xl font-bold sm:text-4xl">{{ $title }}</h2>
    @if ($subtitle)
        <p class="mt-3 text-lg text-ink-600">{{ $subtitle }}</p>
    @endif
</div>
