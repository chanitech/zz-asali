@props(['product', 'active' => false])

@auth
    <form method="POST" action="{{ $active ? route('wishlist.destroy', $product) : route('wishlist.store', $product) }}" {{ $attributes }}>
        @csrf
        @if ($active) @method('DELETE') @endif
        <button type="submit" class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/90 shadow-card ring-1 ring-ink-100 hover:bg-white" aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="{{ $active ? 'Remove '.$product->name.' from wishlist' : 'Add '.$product->name.' to wishlist' }}">
            <x-ui.icon name="heart" @class(['h-5 w-5', 'fill-red-600 stroke-red-600' => $active, 'text-ink-800' => ! $active]) />
        </button>
    </form>
@else
    <a href="{{ route('login') }}" {{ $attributes->class('inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/90 shadow-card ring-1 ring-ink-100 hover:bg-white') }} aria-label="Sign in to save {{ $product->name }} to your wishlist">
        <x-ui.icon name="heart" class="h-5 w-5 text-ink-800" />
    </a>
@endauth
