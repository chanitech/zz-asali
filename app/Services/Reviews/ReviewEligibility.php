<?php

namespace App\Services\Reviews;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;

/**
 * Only customers who actually received a product may review it, and only once.
 */
class ReviewEligibility
{
    /** The customer's most recent delivered order containing the product, which makes the review "verified". */
    public function orderFor(User $user, Product $product): ?Order
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [OrderStatus::Delivered, OrderStatus::Completed])
            ->whereHas('items', fn ($items) => $items->where('product_id', $product->id))
            ->latest('id')
            ->first();
    }

    public function alreadyReviewed(User $user, Product $product): bool
    {
        return Review::query()->where('user_id', $user->id)->where('product_id', $product->id)->exists();
    }
}
