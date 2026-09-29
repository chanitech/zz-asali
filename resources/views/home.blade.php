<x-shop-layout>
    <x-shop.hero-slider :banners="$heroSlides" />

    <section id="after-hero" class="border-b border-ink-100 bg-mist" aria-label="{{ __('Why shop with us') }}">
        <ul class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-5 px-4 pb-8 pt-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ([
                ['leaf', __('100% natural'), __('Raw honey, never heated')],
                ['beaker', __('No added sugar'), __('No syrups, no chemicals')],
                ['shield', __('Safe & top quality'), __('Clean, careful harvesting')],
                ['truck', __('Delivered to you'), __('Nationwide, cash on delivery too')],
            ] as $i => [$icon, $label, $note])
                <x-reveal tag="li" :delay="$i * 90" class="flex items-center gap-3">
                    <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-leaf-700 text-white ring-4 ring-leaf-100"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                    <div><p class="font-bold text-ink-900">{{ $label }}</p><p class="text-sm text-ink-600">{{ $note }}</p></div>
                </x-reveal>
            @endforeach
        </ul>
    </section>

    {{-- Categories --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="categories-heading">
        <x-reveal>
            <x-section-heading id="categories-heading" :eyebrow="__('Shop by category')" :title="__('From the hive to your kitchen')" :subtitle="__('Honey in every form, plus everything else the bees make.')" />
            <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                @foreach ($categories as $category)
                    <li class="flex"><x-category-card :category="$category" class="w-full" /></li>
                @endforeach
            </ul>
        </x-reveal>
    </section>

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="bg-mist py-16 sm:py-20" aria-labelledby="featured-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-reveal>
                    <div class="flex flex-wrap items-end justify-between gap-4">
                        <x-section-heading id="featured-heading" align="left" :eyebrow="__('Our favourites')" :title="__('Featured honey')" />
                        <x-button variant="secondary" :href="route('shop.index')">{{ __('View all products') }}</x-button>
                    </div>
                    <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                        @foreach ($featured as $product)
                            <li class="flex"><x-product-card :product="$product" class="w-full" /></li>
                        @endforeach
                    </ul>
                </x-reveal>
            </div>
        </section>
    @endif

    {{-- Why our honey --}}
    <section id="why" class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="why-heading">
        <div class="grid items-center gap-12 lg:grid-cols-12 lg:gap-14">
            <x-reveal class="relative mx-auto w-full max-w-xl lg:col-span-5 lg:max-w-none">
                <div class="absolute -inset-3 rotate-2 rounded-[2.5rem] bg-honey-200/60" aria-hidden="true"></div>
                <img src="{{ asset('img/why-honey.jpg') }}" alt="{{ __('Honey dripping from a wooden dipper into a pot') }}" width="1200" height="1000" loading="lazy" decoding="async"
                     class="relative aspect-[6/5] w-full rounded-[2rem] object-cover shadow-lift lg:aspect-[4/5]">
                <div class="absolute -bottom-6 right-6 grid h-28 w-28 place-items-center rounded-full bg-gradient-to-br from-honey-300 via-honey-500 to-honey-700 text-center shadow-lift ring-4 ring-white sm:h-32 sm:w-32" aria-hidden="true">
                    <div>
                        <p class="text-2xl font-black leading-none text-ink-900 sm:text-3xl">100%</p>
                        <p class="mt-0.5 text-xs font-extrabold uppercase tracking-wide text-ink-900">{{ __('Natural') }}</p>
                    </div>
                    <span class="absolute -bottom-3 whitespace-nowrap rounded-md bg-chili-600 px-3 py-1 text-[10px] font-bold uppercase tracking-wide text-white shadow">{{ __('Good for health') }}</span>
                </div>
            </x-reveal>

            <div class="lg:col-span-7">
                <x-reveal>
                    <x-section-heading id="why-heading" align="left" :eyebrow="__('Benefits of honey')" :title="__('Nothing added. Nothing taken away.')" :subtitle="__('Pure honey from Tanzania’s forests, the way nature made it.')" />
                </x-reveal>
                <ul class="mt-10 grid gap-5 sm:grid-cols-2">
                    @foreach ([
                        ['leaf', __('100% natural'), __('Raw honey from clean Tanzanian forests, collected by local beekeepers in clean, safe ways.')],
                        ['heart', __('Essential for health'), __('Rich in enzymes, vitamins and minerals that help the body work well.')],
                        ['shield', __('Protects and heals'), __('Helps strengthen the body’s immunity and is used as a remedy for many ailments.')],
                        ['beaker', __('No sugar, no chemicals'), __('Never heated and never mixed with sugar or chemicals: safe and top quality.')],
                    ] as $i => [$icon, $label, $text])
                        <x-reveal tag="li" :delay="$i * 100" class="rounded-3xl bg-white p-6 shadow-card transition-shadow duration-300 hover:shadow-lift">
                            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-leaf-700 text-white ring-4 ring-leaf-100"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                            <h3 class="mt-4 text-xl font-semibold">{{ $label }}</h3>
                            <p class="mt-2 text-ink-700">{{ $text }}</p>
                        </x-reveal>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Best sellers --}}
    @if ($bestSellers->isNotEmpty())
        <section class="bg-mist py-16 sm:py-20" aria-labelledby="best-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-reveal>
                    <x-section-heading id="best-heading" :eyebrow="__('Loved by customers')" :title="__('Best sellers')" />
                    <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                        @foreach ($bestSellers as $product)
                            <li class="flex"><x-product-card :product="$product" class="w-full" /></li>
                        @endforeach
                    </ul>
                </x-reveal>
            </div>
        </section>
    @endif

    {{-- How it's harvested --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="harvest-heading">
        <x-reveal>
            <x-section-heading id="harvest-heading" :eyebrow="__('From hive to jar')" :title="__('How we harvest')" :subtitle="__('Four gentle steps, done by hand.')" />
        </x-reveal>
        <ol class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                [__('Calm the bees'), __('A little cool smoke settles the colony so our beekeepers can work gently.')],
                [__('Choose ripe frames'), __('We only take frames the bees have capped with wax, and always leave plenty behind.')],
                [__('Uncap and spin'), __('The cappings are sliced off and the frames spun, so the comb stays whole for the bees.')],
                [__('Strain, settle, jar'), __('One pass through cloth, a couple of days to settle, then jarred and labelled by hand.')],
            ] as $i => [$label, $text])
                <x-reveal tag="li" :delay="$i * 100" class="relative rounded-3xl border border-ink-100 bg-mist p-6">
                    <span class="flex h-12 w-12 items-center justify-center bg-honey-500 font-display text-xl font-bold text-ink-900 [clip-path:polygon(50%_0,100%_25%,100%_75%,50%_100%,0_75%,0_25%)]">{{ $i + 1 }}</span>
                    <h3 class="mt-4 text-xl font-semibold">{{ $label }}</h3>
                    <p class="mt-2 text-ink-700">{{ $text }}</p>
                </x-reveal>
            @endforeach
        </ol>

        @if ($apiaryStats && $apiaryStats->hives > 0)
            <x-reveal tag="dl" class="mt-12 grid grid-cols-3 divide-x divide-white/20 rounded-3xl bg-gradient-to-br from-leaf-700 to-leaf-900 py-8 text-center text-white shadow-lift">
                @foreach ([[$apiaryStats->hives, __('hives')], [$apiaryStats->beekeepers, __('beekeepers')], [$apiaryStats->regions, __('regions')]] as [$number, $label])
                    <div class="flex flex-col px-2">
                        <dt class="order-2 text-sm text-white/80 sm:text-base">{{ $label }}</dt>
                        <dd class="font-display text-3xl font-bold text-honey-300 sm:text-5xl">{{ number_format($number) }}</dd>
                    </div>
                @endforeach
            </x-reveal>
        @endif
    </section>

    {{-- Wholesale promo --}}
    @if ($promo)
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="{{ $promo->tr('title') }}">
            <x-reveal class="relative overflow-hidden rounded-[2rem] bg-ink-900 px-6 py-12 text-white sm:px-12">
                <div class="absolute inset-0 bg-honeycomb opacity-40" aria-hidden="true"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-6">
                    <div class="max-w-2xl">
                        <h2 class="font-display text-3xl font-semibold text-white sm:text-4xl">{{ $promo->tr('title') }}</h2>
                        <p class="mt-2 text-lg text-white/90">{{ $promo->tr('subtitle') }}</p>
                    </div>
                    @if ($promo->cta_url)
                        <x-button size="lg" :href="$promo->cta_url">{{ $promo->tr('cta_label') }}</x-button>
                    @endif
                </div>
            </x-reveal>
        </section>
    @endif

    {{-- Testimonials --}}
    @if ($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="reviews-heading">
            <x-reveal>
                <x-section-heading id="reviews-heading" :eyebrow="__('Kind words')" :title="__('What our customers say')" />
            </x-reveal>
            <ul class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials->take(3) as $i => $testimonial)
                    <x-reveal tag="li" :delay="$i * 100" class="flex flex-col rounded-3xl bg-white p-6 shadow-card transition-shadow duration-300 hover:shadow-lift">
                        <x-rating-stars :rating="$testimonial->rating" />
                        <blockquote class="mt-4 flex-1 text-lg text-ink-800">&ldquo;{{ $testimonial->tr('quote') }}&rdquo;</blockquote>
                        <p class="mt-5 font-semibold">{{ $testimonial->name }}<span class="block text-sm font-normal text-ink-600">{{ $testimonial->location }}</span></p>
                    </x-reveal>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Latest from the blog --}}
    @if ($posts->isNotEmpty())
        <section class="bg-mist py-16 sm:py-20" aria-labelledby="blog-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-reveal>
                    <x-section-heading id="blog-heading" :eyebrow="__('From the journal')" :title="__('Recipes, tips and stories')" />
                    <ul class="mt-10 grid gap-6 md:grid-cols-3">
                        @foreach ($posts as $post)
                            <li class="flex"><a href="{{ route('blog.show', $post) }}" class="flex w-full flex-col rounded-3xl bg-white p-6 shadow-card transition hover:-translate-y-1 hover:shadow-lift">
                                <x-badge class="self-start">{{ $post->category }}</x-badge>
                                <h3 class="mt-3 text-xl font-semibold">{{ $post->title }}</h3>
                                <p class="mt-2 text-ink-700">{{ $post->excerpt }}</p>
                            </a></li>
                        @endforeach
                    </ul>
                </x-reveal>
            </div>
        </section>
    @endif

    {{-- Photo wall --}}
    @if ($featured->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="follow-heading">
            <x-reveal>
            <x-section-heading id="follow-heading" :eyebrow="__('On the shelf')" :title="__('Follow the hive')"
                :subtitle="($site['social']['Instagram'] ?? null) ? __('Behind the scenes on Instagram.') : __('A look at what is fresh in the shop.')" />
            <ul class="mt-10 grid grid-cols-3 gap-2 sm:gap-4 lg:grid-cols-6">
                @foreach ($featured->take(6) as $product)
                    <li class="aspect-square overflow-hidden rounded-2xl">
                        <a href="{{ $site['social']['Instagram'] ?? route('products.show', $product) }}" class="block h-full w-full transition hover:scale-105" aria-label="{{ $product->tr('name') }}">
                            <x-product-image :product="$product" :index="1" sizes="(min-width: 1024px) 16vw, 33vw" />
                        </a>
                    </li>
                @endforeach
            </ul>
            </x-reveal>
        </section>
    @endif
</x-shop-layout>
