<x-shop-layout :title="'Review '.$product->name" :noindex="true">
    <div class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
        <h1 class="text-4xl font-semibold">Review {{ $product->name }}</h1>
        <p class="mt-2 text-ink-700">Reviews are checked before they appear. Tell others what you thought.</p>

        <form method="POST" action="{{ route('products.reviews.store', $product) }}" class="mt-8 rounded-3xl bg-white p-6 shadow-card sm:p-8" novalidate>
            @csrf

            <fieldset>
                <legend class="text-sm font-semibold text-ink-800">Your rating</legend>
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach (range(5, 1) as $stars)
                        <label class="flex min-h-11 cursor-pointer items-center gap-2 rounded-full px-4 ring-1 ring-inset ring-ink-300 has-[:checked]:bg-honey-50 has-[:checked]:ring-2 has-[:checked]:ring-honey-700">
                            <input type="radio" name="rating" value="{{ $stars }}" @checked((int) old('rating') === $stars) class="h-4 w-4 border-ink-400 text-honey-700 focus:ring-honey-700">
                            {{ $stars }} {{ Str::plural('star', $stars) }}
                        </label>
                    @endforeach
                </div>
                @error('rating')<p class="mt-2 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            </fieldset>

            <div class="mt-5">
                <label for="title" class="block text-sm font-semibold text-ink-800">Headline <span class="font-normal text-ink-600">(optional)</span></label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" maxlength="120" class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700">
                @error('title')<p class="mt-1.5 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="mt-5">
                <label for="body" class="block text-sm font-semibold text-ink-800">Your review</label>
                <textarea id="body" name="body" rows="5" maxlength="2000" aria-required="true" class="mt-1.5 block w-full rounded-xl border-ink-400 focus:border-honey-700 focus:ring-honey-700">{{ old('body') }}</textarea>
                @error('body')<p class="mt-1.5 text-sm text-red-800" role="alert">{{ $message }}</p>@enderror
            </div>

            <div class="mt-6 flex gap-3">
                <x-button type="submit">Submit review</x-button>
                <x-button variant="secondary" :href="route('products.show', $product)">Cancel</x-button>
            </div>
        </form>
    </div>
</x-shop-layout>
