@props(['banners'])

@php
    // Admins mark words to highlight in a headline with *asterisks*; the rest is escaped.
    $headline = fn (?string $text) => preg_replace('/\*(.+?)\*/u', '<span class="hero-accent">$1</span>', e((string) $text));

    $slides = $banners->values()->map(fn ($banner) => [
        'eyebrow' => $banner->tr('eyebrow'),
        'title' => $banner->tr('title'),
        'lead' => $banner->tr('subtitle'),
        'primary' => filled($banner->cta_label) && filled($banner->cta_url) ? [$banner->tr('cta_label'), $banner->cta_url] : null,
        'secondary' => filled($banner->secondary_cta_label) && filled($banner->secondary_cta_url) ? [$banner->tr('secondary_cta_label'), $banner->secondary_cta_url] : null,
        'image' => $banner->getFirstMediaUrl('image', 'wide') ?: null,
    ])->all();

    if ($slides === []) {
        $slides = [[
            'eyebrow' => $site['tagline'] ?: null,
            'title' => __('Raw honey from *Tanzania’s forests*'),
            'lead' => __('Unheated honey, never mixed with sugar or chemicals — golden, full of flavour and collected from local beekeepers.'),
            'primary' => [__('Shop honey'), route('shop.index')],
            'secondary' => [__('Our story'), route('pages.show', 'about-us')],
            'image' => null,
        ]];
    }

    $count = count($slides);
@endphp

<section
    x-data="heroSlider({{ $count }})"
    @mouseenter="pause()" @mouseleave="resume()"
    @focusin="pause()" @focusout="resume()"
    @keydown.arrow-left="prev()" @keydown.arrow-right="next()"
    @touchstart.passive="touchStart($event)" @touchend.passive="touchEnd($event)"
    class="hero-slider relative isolate overflow-hidden bg-ink-950 text-white"
    aria-roledescription="carousel"
    aria-label="{{ __('Featured') }}"
>
    @foreach ($slides as $i => $slide)
        <div
            @class(['hero-slide relative', 'is-active' => $i === 0])
            :class="{ 'is-active': current === {{ $i }} }"
            role="group"
            aria-roledescription="slide"
            aria-label="{{ __(':n of :count', ['n' => $i + 1, 'count' => $count]) }}"
        >
            <div class="hero-bg" style="background-image: url('{{ $slide['image'] ?? asset('img/hero/slide-'.($i % 3 + 1).'.jpg') }}')" aria-hidden="true"></div>
            <div class="hero-scrim" aria-hidden="true"></div>

            <div class="relative mx-auto grid min-h-[34rem] max-w-7xl items-center gap-10 px-4 pb-32 pt-16 sm:min-h-[40rem] sm:px-6 lg:min-h-[46rem] lg:grid-cols-12 lg:px-8 lg:pb-36 lg:pt-20">
                <div class="hero-copy lg:col-span-7 xl:col-span-6">
                    @if ($slide['eyebrow'])
                        <p class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-honey-200 backdrop-blur">
                            <x-ui.icon name="leaf" class="h-4 w-4 text-honey-300" />{{ $slide['eyebrow'] }}
                        </p>
                    @else
                        <span></span>
                    @endif

                    <{{ $i === 0 ? 'h1' : 'h2' }} class="mt-5 text-4xl font-extrabold leading-[1.04] tracking-tight text-white [text-shadow:0_2px_30px_rgba(23,17,11,0.45)] sm:text-6xl lg:text-7xl">{!! $headline($slide['title']) !!}</{{ $i === 0 ? 'h1' : 'h2' }}>

                    @if ($slide['lead'])
                        <p class="mt-5 max-w-xl text-lg leading-relaxed text-white/85 sm:text-xl">{{ $slide['lead'] }}</p>
                    @else
                        <span></span>
                    @endif

                    <div class="mt-8 flex flex-wrap gap-3">
                        @if ($slide['primary'])
                            <x-button size="lg" :href="$slide['primary'][1]">{{ $slide['primary'][0] }} <x-ui.icon name="arrow-right" class="h-5 w-5" /></x-button>
                        @endif
                        @if ($slide['secondary'])
                            <x-button size="lg" variant="glass" :href="$slide['secondary'][1]">{{ $slide['secondary'][0] }}</x-button>
                        @endif
                    </div>

                    <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-white/80">
                        <li class="inline-flex items-center gap-2"><x-ui.icon name="leaf" class="h-5 w-5 text-honey-400" />{{ __('100% natural') }}</li>
                        <li class="inline-flex items-center gap-2"><x-ui.icon name="beaker" class="h-5 w-5 text-honey-400" />{{ __('No added sugar') }}</li>
                        <li class="inline-flex items-center gap-2"><x-ui.icon name="truck" class="h-5 w-5 text-honey-400" />{{ __('Delivered nationwide') }}</li>
                    </ul>
                </div>

            </div>
        </div>
    @endforeach

    @if ($count > 1)
        <button type="button" @click="prev()" class="absolute left-4 top-1/2 z-20 hidden h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/25 lg:flex xl:left-6" aria-label="{{ __('Previous slide') }}">
            <x-ui.icon name="chevron-left" class="h-6 w-6" />
        </button>
        <button type="button" @click="next()" class="absolute right-4 top-1/2 z-20 hidden h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white ring-1 ring-white/30 backdrop-blur transition hover:bg-white/25 lg:flex xl:right-6" aria-label="{{ __('Next slide') }}">
            <x-ui.icon name="chevron-right" class="h-6 w-6" />
        </button>

        <div class="absolute inset-x-0 bottom-20 z-20 flex justify-center gap-2 sm:bottom-24">
            @foreach ($slides as $i => $slide)
                <button
                    type="button"
                    @click="go({{ $i }})"
                    class="relative h-1.5 overflow-hidden rounded-full bg-white/30 transition-all duration-300 hover:bg-white/50"
                    :class="current === {{ $i }} ? 'w-14' : 'w-7'"
                    :aria-current="current === {{ $i }}"
                    aria-label="{{ __('Go to slide :n', ['n' => $i + 1]) }}"
                >
                    <span class="absolute inset-y-0 left-0 rounded-full bg-gradient-to-r from-honey-400 to-chili-500" :style="current === {{ $i }} ? `width: ${reducedMotion ? 100 : progress}%` : 'width: 0%'"></span>
                </button>
            @endforeach
        </div>
    @endif

    <a href="#after-hero" class="hero-scroll-cue absolute bottom-20 right-8 z-20 hidden h-10 w-6 rounded-full border-2 border-white/50 lg:block" aria-label="{{ __('Scroll to content') }}">
        <span class="absolute left-1/2 top-2 h-2 w-1 -ml-0.5 rounded bg-white"></span>
    </a>

    <svg class="absolute inset-x-0 bottom-0 z-10 block h-12 w-full text-mist sm:h-16" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
        <path fill="currentColor" d="M0,40 C240,80 480,8 720,28 C960,48 1200,80 1440,44 L1440,80 L0,80 Z" />
    </svg>
</section>
