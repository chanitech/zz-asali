<div>
    @if ($subscribed)
        <p class="flex items-center gap-3 rounded-2xl bg-leaf-700 px-5 py-4 font-medium text-white" role="status">
            <x-ui.icon name="check" class="h-6 w-6 shrink-0" /> Thank you! You're on the list.
        </p>
    @else
        <form wire:submit="subscribe" class="flex flex-col gap-3 sm:flex-row" novalidate>
            <div class="flex-1">
                <label for="newsletter-email" class="sr-only">Email address</label>
                <input id="newsletter-email" type="email" wire:model="email" placeholder="Your email address" autocomplete="email"
                       @error('email') aria-invalid="true" aria-describedby="newsletter-error" @enderror
                       class="w-full rounded-full border-0 bg-cream px-5 py-3.5 text-bark-900 placeholder:text-bark-500 focus:ring-2 focus:ring-honey-400">
                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label>Leave this field empty <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
                </div>
                @error('email')
                    <p id="newsletter-error" class="mt-2 text-sm text-honey-200" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <x-button type="submit" size="md" class="shrink-0" wire:loading.attr="disabled">Subscribe</x-button>
        </form>
    @endif
</div>
