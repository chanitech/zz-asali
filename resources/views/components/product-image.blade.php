@props(['product', 'index' => 0, 'conversion' => 'card', 'eager' => false, 'sizes' => '(min-width: 1024px) 25vw, 50vw'])

@php
    $photo = $product->getMedia('images')->get($index);

    // The placeholder entry Spatie adds to its own srcset is left out: sizes is known here.
    $srcset = $photo?->hasResponsiveImages($conversion)
        ? $photo->responsiveImages($conversion)->files->map(fn ($file) => $file->url().' '.$file->width().'w')->implode(', ')
        : null;
@endphp

<img src="{{ $photo?->getUrl($conversion) ?? \App\Support\StockPhoto::forProduct($product) }}"
     @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif
     alt="{{ $product->tr('name') }}"
     {{ $attributes->class('h-full w-full object-cover') }}
     loading="{{ $eager ? 'eager' : 'lazy' }}"
     decoding="async">
