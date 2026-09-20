<x-shop-layout :title="$page->meta_title ?: $page->title" :description="$page->meta_description">
    <article class="mx-auto max-w-3xl px-4 py-14 sm:px-6 lg:py-20">
        <h1 class="text-4xl font-semibold sm:text-5xl">{{ $page->title }}</h1>
        <x-markdown :text="$page->body" class="mt-8 text-lg" />
    </article>
</x-shop-layout>
