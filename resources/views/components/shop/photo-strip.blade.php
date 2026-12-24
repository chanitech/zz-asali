{{-- Endless strip of photos. The second copy only makes the loop seamless, so it is hidden from screen readers. --}}
@php
    $photos = [
        'bees-comb' => __('Bees working on honeycomb'),
        'jars-dipper' => __('Jars of golden honey with a dipper'),
        'keeper-garden' => __('A beekeeper tending a hive'),
        'comb-jar' => __('Honeycomb standing in a jar of honey'),
        'golden-comb' => __('Bees on golden comb'),
        'spoon-pour' => __('Honey pouring from a spoon'),
        'sunflower' => __('A bee on a sunflower'),
        'jar-shades' => __('Honey in every shade, from pale to dark'),
    ];
@endphp

<div x-data="{ paused: false }" class="relative">
    <div class="photo-strip" :class="paused && 'is-paused'">
        <div class="photo-strip-track">
            @foreach ([false, true] as $copy)
                <ul class="flex shrink-0 gap-4 pr-4 sm:gap-6 sm:pr-6" @if ($copy) aria-hidden="true" @endif>
                    @foreach ($photos as $photo => $alt)
                        <li @class(['group h-52 w-64 shrink-0 overflow-hidden rounded-3xl shadow-card sm:h-72 sm:w-96', 'sm:mt-8' => $loop->even])>
                            <img src="{{ \App\Support\StockPhoto::url($photo) }}" alt="{{ $copy ? '' : $alt }}" loading="lazy" decoding="async" class="h-full w-full object-cover transition-transform duration-[1200ms] ease-out group-hover:scale-110">
                        </li>
                    @endforeach
                </ul>
            @endforeach
        </div>
    </div>
    <div class="mt-6 text-center">
        <button type="button" @click="paused = ! paused" class="inline-flex min-h-11 items-center rounded-full px-5 text-sm font-semibold text-ink-700 ring-1 ring-inset ring-ink-200 transition hover:bg-mist">
            <span x-show="! paused">{{ __('Pause the photos') }}</span>
            <span x-show="paused" x-cloak>{{ __('Play the photos') }}</span>
        </button>
    </div>
</div>
