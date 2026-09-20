<?php

namespace App\Services\Pricing;

/**
 * The amounts on an order, all in minor units.
 */
readonly class OrderTotals
{
    public function __construct(
        public int $subtotal,
        public int $discount,
        public int $shipping,
        public int $tax,
    ) {}

    public function total(): int
    {
        return $this->subtotal - $this->discount + $this->shipping + $this->tax;
    }
}
