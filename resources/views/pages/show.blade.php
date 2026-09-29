<x-shop-layout :title="$page->tr('meta_title') ?: $page->tr('title')" :description="$page->tr('meta_description')">
    <article class="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:py-20">
        <h1 class="text-4xl font-semibold sm:text-5xl">{{ $page->tr('title') }}</h1>
        <x-markdown :text="$page->tr('body')" class="mt-8 text-lg" />
    </article>
</x-shop-layout>
