<x-shop-layout :title="$page->tr('meta_title') ?: $page->tr('title')" :description="$page->tr('meta_description')">
    <x-photo-banner :image="\App\Support\StockPhoto::url($page->slug === 'about-us' ? 'keeper-garden' : 'golden-comb')" focus="center 22%">
        <h1 class="text-4xl font-bold text-white sm:text-6xl">{{ $page->tr('title') }}</h1>
    </x-photo-banner>
    <article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:py-16">
        <x-reveal><x-markdown :text="$page->tr('body')" class="text-lg" /></x-reveal>
    </article>
</x-shop-layout>
