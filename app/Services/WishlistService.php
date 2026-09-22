<?php

namespace App\Services;

/**
 * The signed-in shopper's wishlist, read once per request so every product card can show its heart.
 * Registered as a scoped service.
 */
class WishlistService
{
    /** @var array<int, int>|null */
    private ?array $ids = null;

    /**
     * @return array<int, int>
     */
    public function ids(): array
    {
        return $this->ids ??= auth()->user()?->wishlist()->pluck('products.id')->all() ?? [];
    }

    public function has(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }
}
