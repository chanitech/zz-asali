<?php

namespace App\Services\Cart;

use App\Enums\CartIssue;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariant;

/**
 * One row of the cart as the shopper sees it: the current price and any reason it cannot be bought.
 */
readonly class CartLine
{
    public function __construct(
        public CartItem $item,
        public ProductVariant $variant,
        public Product $product,
        public int $quantity,
        public int $unitPrice,
        public ?CartIssue $issue,
    ) {}

    public function total(): int
    {
        return $this->unitPrice * $this->quantity;
    }

    public function canCheckout(): bool
    {
        return $this->issue === null;
    }
}
