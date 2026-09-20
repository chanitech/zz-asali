<?php

namespace App\Services\Cart;

use App\Models\Coupon;
use Illuminate\Support\Collection;

/**
 * A snapshot of the cart: its lines, the coupon that applies, and the amounts before delivery.
 */
readonly class CartSummary
{
    /**
     * @param  Collection<int, CartLine>  $lines
     */
    public function __construct(
        public Collection $lines,
        public int $subtotal,
        public ?Coupon $coupon,
        public int $discount,
        public ?string $couponNotice,
    ) {}

    public function isEmpty(): bool
    {
        return $this->lines->isEmpty();
    }

    public function itemCount(): int
    {
        return $this->lines->sum('quantity');
    }

    /** Subtotal after the coupon. */
    public function discountedSubtotal(): int
    {
        return $this->subtotal - $this->discount;
    }

    public function hasIssues(): bool
    {
        return $this->lines->contains(fn (CartLine $line) => ! $line->canCheckout());
    }

    public function canCheckout(): bool
    {
        return ! $this->isEmpty() && ! $this->hasIssues();
    }
}
