<?php

namespace App\Services\Cart;

use App\Enums\CartIssue;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

/**
 * The single place that decides whether a variant may be bought, and how many.
 */
class Availability
{
    /**
     * Why the shopper cannot buy $quantity of this variant, or null when they can.
     * The variant needs its product and the product's category loaded.
     */
    public function issueFor(ProductVariant $variant, int $quantity, ?User $user): ?CartIssue
    {
        $product = $variant->product;

        if ($variant->trashed() || ! $variant->is_active || ! $this->isPublished($product)) {
            return CartIssue::Unavailable;
        }

        if ($product->is_wholesale_only && ! $user?->isWholesale()) {
            return CartIssue::WholesaleOnly;
        }

        if ($variant->stock < 1) {
            return CartIssue::SoldOut;
        }

        if ($quantity > $variant->stock) {
            return CartIssue::LowStock;
        }

        return null;
    }

    /** The most of this variant one order line may hold. */
    public function maxQuantity(ProductVariant $variant): int
    {
        return max(0, min($variant->stock, (int) config('shop.max_line_quantity')));
    }

    private function isPublished(?Product $product): bool
    {
        return $product !== null && ! $product->trashed() && $product->is_active && $product->category->is_active;
    }
}
