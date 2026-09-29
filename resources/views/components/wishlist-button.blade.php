@props(['product', 'active' => false])

@auth
    <form method="POST" action="{{ $active ? route('wishlist.destroy', $product) : route('wishlist.store', $product) }}" {{ $attributes }}>
        @csrf
        @if ($active) @method('DELETE') @endif
        <button type="submit" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/90 shadow-card ring-1 ring-ink-100 hover:bg-white" aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ $active ? __('Remove :name from wishlist', ['name' => $product->tr('name')]) : __('Add :name to wishlist', ['name' => $product->tr('name')]) }}">
            <x-ui.icon name="heart" @class(['h-5 w-5', 'fill-chili-600 stroke-chili-600' => $active, 'text-ink-800' => ! $active]) />
        </button>
    </form>
@else
    <a href="{{ route('login') }}" {{ $attributes->class('inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/90 shadow-card ring-1 ring-ink-100 hover:bg-white') }} aria-label="{{ __('Sign in to save :name to your wishlist', ['name' => $product->tr('name')]) }}">
        <x-ui.icon name="heart" class="h-5 w-5 text-ink-800" />
    </a>
@endauth
