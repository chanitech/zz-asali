@props(['image', 'focus' => 'center'])

{{-- Page header over a slowly moving photo. The text column sits on the dark side. --}}
<section {{ $attributes->class('relative isolate overflow-hidden bg-ink-950 text-white') }}>
    <div class="photo-drift absolute inset-0 -z-20 bg-cover" style="background-image: url('{{ $image }}'); background-position: {{ $focus }}" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink-950/85 via-ink-950/55 to-ink-950/35 sm:to-ink-950/0" aria-hidden="true"></div>
    <div class="animate-fade-in-up mx-auto max-w-7xl px-4 py-14 [text-shadow:0_1px_14px_rgba(23,17,11,0.55)] sm:px-6 sm:py-24 lg:px-8">{{ $slot }}</div>
</section>
