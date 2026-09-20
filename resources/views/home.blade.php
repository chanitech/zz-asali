@php
    $heroImage = $hero?->getFirstMediaUrl('image', 'wide');
@endphp

<x-shop-layout>
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-honeycomb">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-16 lg:px-8 lg:py-24">
            <div>
                <p class="text-sm font-semibold uppercase tracking-widest text-honey-700">{{ $site['tagline'] }}</p>
                <h1 class="mt-4 text-5xl font-semibold leading-[1.05] sm:text-6xl">{{ $hero?->title ?? 'Honey the way the bees made it' }}</h1>
                <p class="mt-5 max-w-xl text-xl text-bark-700">{{ $hero?->subtitle ?? 'Raw, unfiltered and traceable to the apiary. Delivered to your door.' }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-button size="lg" :href="$hero?->cta_url ?: route('shop.index')">{{ $hero?->cta_label ?: 'Shop honey' }} <x-ui.icon name="arrow-right" class="h-5 w-5" /></x-button>
                    <x-button size="lg" variant="secondary" :href="route('pages.show', 'about-us')">Our story</x-button>
                </div>
            </div>

            <div class="relative">
                @if ($heroImage)
                    <img src="{{ $heroImage }}" alt="{{ $hero->title }}" class="aspect-[4/3] w-full rounded-[2rem] object-cover shadow-lift" fetchpriority="high">
                @else
                    <div class="grid grid-cols-5 grid-rows-2 gap-4">
                        <div class="col-span-3 row-span-2 overflow-hidden rounded-[2rem] shadow-lift"><x-product-art shape="jar" seed="hero-jar" /></div>
                        <div class="col-span-2 aspect-square overflow-hidden rounded-3xl shadow-card"><x-product-art shape="comb" seed="hero-comb" :frame="1" /></div>
                        <div class="col-span-2 aspect-square overflow-hidden rounded-3xl shadow-card"><x-product-art shape="dropper" seed="hero-dropper" :frame="2" /></div>
                    </div>
                @endif
            </div>
        </div>

        <div class="border-y border-bark-100 bg-white/60">
            <ul class="mx-auto grid max-w-7xl grid-cols-2 gap-x-6 gap-y-4 px-4 py-6 sm:px-6 lg:grid-cols-4 lg:px-8">
                @foreach ([['leaf', 'Raw & unfiltered', 'Never heated above hive temperature'], ['pin', 'Traceable', 'Every jar names its apiary'], ['shield', 'No additives', 'One ingredient: honey'], ['truck', 'Delivered fresh', 'Nationwide, cash on delivery too']] as [$icon, $label, $note])
                    <li class="flex items-start gap-3">
                        <x-ui.icon :name="$icon" class="mt-0.5 h-7 w-7 shrink-0 text-honey-700" />
                        <div><p class="font-semibold">{{ $label }}</p><p class="text-sm text-bark-600">{{ $note }}</p></div>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Categories --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="categories-heading">
        <x-section-heading id="categories-heading" eyebrow="Shop by category" title="From the hive to your kitchen" subtitle="Honey in every form, plus everything else the bees make." />
        <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
            @foreach ($categories as $category)
                <li class="flex"><x-category-card :category="$category" class="w-full" /></li>
            @endforeach
        </ul>
    </section>

    {{-- Featured --}}
    @if ($featured->isNotEmpty())
        <section class="bg-white/60 py-16 sm:py-20" aria-labelledby="featured-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <x-section-heading id="featured-heading" align="left" eyebrow="Our favourites" title="Featured honey" />
                    <x-button variant="secondary" :href="route('shop.index')">View all products</x-button>
                </div>
                <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($featured as $product)
                        <li class="flex"><x-product-card :product="$product" class="w-full" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Why our honey --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="why-heading">
        <x-section-heading id="why-heading" eyebrow="Why our honey" title="Nothing added. Nothing taken away." subtitle="We keep it simple, because good honey doesn't need anything else." />
        <ul class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['leaf', 'Raw & unfiltered', 'Strained once through cloth to remove wax, and never pasteurised, so the pollen and flavour stay in the jar.'],
                ['pin', 'Traceable to the apiary', 'Each batch is labelled with its apiary and harvest date. You always know where your honey came from.'],
                ['shield', 'No additives, ever', 'No syrups, no flavourings, no blending with imported honey. One ingredient, and it is honey.'],
                ['beaker', 'Tested in a lab', 'We test batches for purity and moisture, and publish the results on request.'],
            ] as [$icon, $label, $text])
                <li class="rounded-3xl bg-white p-6 shadow-card">
                    <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-honey-100 text-honey-800"><x-ui.icon :name="$icon" class="h-6 w-6" /></span>
                    <h3 class="mt-4 text-xl font-semibold">{{ $label }}</h3>
                    <p class="mt-2 text-bark-700">{{ $text }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Best sellers --}}
    @if ($bestSellers->isNotEmpty())
        <section class="bg-white/60 py-16 sm:py-20" aria-labelledby="best-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-section-heading id="best-heading" eyebrow="Loved by customers" title="Best sellers" />
                <ul class="mt-10 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                    @foreach ($bestSellers as $product)
                        <li class="flex"><x-product-card :product="$product" class="w-full" /></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- How it's harvested --}}
    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="harvest-heading">
        <x-section-heading id="harvest-heading" eyebrow="From hive to jar" title="How we harvest" subtitle="Four gentle steps, done by hand." />
        <ol class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Calm the bees', 'A little cool smoke settles the colony so our beekeepers can work gently.'],
                ['Choose ripe frames', 'We only take frames the bees have capped with wax, and always leave plenty behind.'],
                ['Uncap and spin', 'The cappings are sliced off and the frames spun, so the comb stays whole for the bees.'],
                ['Strain, settle, jar', 'One pass through cloth, a couple of days to settle, then jarred and labelled by hand.'],
            ] as $i => [$label, $text])
                <li class="relative rounded-3xl border border-bark-100 bg-cream-100 p-6">
                    <span class="flex h-12 w-12 items-center justify-center bg-honey-500 font-display text-xl font-bold text-bark-900 [clip-path:polygon(50%_0,100%_25%,100%_75%,50%_100%,0_75%,0_25%)]">{{ $i + 1 }}</span>
                    <h3 class="mt-4 text-xl font-semibold">{{ $label }}</h3>
                    <p class="mt-2 text-bark-700">{{ $text }}</p>
                </li>
            @endforeach
        </ol>

        @if ($apiaryStats && $apiaryStats->hives > 0)
            <dl class="mt-12 grid grid-cols-3 divide-x divide-bark-200 rounded-3xl bg-bark-800 py-8 text-center text-cream">
                @foreach ([[$apiaryStats->hives, 'hives'], [$apiaryStats->beekeepers, 'beekeepers'], [$apiaryStats->regions, 'regions']] as [$number, $label])
                    <div class="px-2">
                        <dt class="order-2 text-sm text-cream/80 sm:text-base">{{ $label }}</dt>
                        <dd class="font-display text-3xl font-bold text-honey-300 sm:text-5xl">{{ number_format($number) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </section>

    {{-- Wholesale promo --}}
    @if ($promo)
        <section class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8" aria-label="{{ $promo->title }}">
            <div class="relative overflow-hidden rounded-[2rem] bg-leaf-800 px-6 py-12 text-white sm:px-12">
                <div class="absolute inset-0 bg-honeycomb opacity-30" aria-hidden="true"></div>
                <div class="relative flex flex-wrap items-center justify-between gap-6">
                    <div class="max-w-2xl">
                        <h2 class="font-display text-3xl font-semibold text-white sm:text-4xl">{{ $promo->title }}</h2>
                        <p class="mt-2 text-lg text-white/90">{{ $promo->subtitle }}</p>
                    </div>
                    @if ($promo->cta_url)
                        <x-button size="lg" :href="$promo->cta_url">{{ $promo->cta_label }}</x-button>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- Testimonials --}}
    @if ($testimonials->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="reviews-heading">
            <x-section-heading id="reviews-heading" eyebrow="Kind words" title="What our customers say" />
            <ul class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($testimonials->take(3) as $testimonial)
                    <li class="flex flex-col rounded-3xl bg-white p-6 shadow-card">
                        <x-rating-stars :rating="$testimonial->rating" />
                        <blockquote class="mt-4 flex-1 text-lg text-bark-800">&ldquo;{{ $testimonial->quote }}&rdquo;</blockquote>
                        <p class="mt-5 font-semibold">{{ $testimonial->name }}<span class="block text-sm font-normal text-bark-600">{{ $testimonial->location }}</span></p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Latest from the blog --}}
    @if ($posts->isNotEmpty())
        <section class="bg-white/60 py-16 sm:py-20" aria-labelledby="blog-heading">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <x-section-heading id="blog-heading" eyebrow="From the journal" title="Recipes, tips and stories" />
                <ul class="mt-10 grid gap-6 md:grid-cols-3">
                    @foreach ($posts as $post)
                        <li class="flex"><a href="{{ route('blog.show', $post) }}" class="flex w-full flex-col rounded-3xl bg-white p-6 shadow-card transition hover:-translate-y-1 hover:shadow-lift">
                            <x-badge class="self-start">{{ $post->category }}</x-badge>
                            <h3 class="mt-3 text-xl font-semibold">{{ $post->title }}</h3>
                            <p class="mt-2 text-bark-700">{{ $post->excerpt }}</p>
                        </a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Photo wall --}}
    @if ($featured->isNotEmpty())
        <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" aria-labelledby="follow-heading">
            <x-section-heading id="follow-heading" eyebrow="On the shelf" title="Follow the hive"
                :subtitle="($site['social']['Instagram'] ?? null) ? 'Behind the scenes on Instagram.' : 'A look at what is fresh in the shop.'" />
            <ul class="mt-10 grid grid-cols-3 gap-2 sm:gap-4 lg:grid-cols-6">
                @foreach ($featured->take(6) as $product)
                    <li class="aspect-square overflow-hidden rounded-2xl">
                        <a href="{{ $site['social']['Instagram'] ?? route('products.show', $product) }}" class="block h-full w-full transition hover:scale-105" aria-label="{{ $product->name }}">
                            <x-product-image :product="$product" :index="1" sizes="(min-width: 1024px) 16vw, 33vw" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-shop-layout>
