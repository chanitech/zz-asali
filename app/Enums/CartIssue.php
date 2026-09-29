<?php

namespace App\Enums;

use App\Models\ProductVariant;

/**
 * Why a cart line cannot be bought as it stands.
 */
enum CartIssue: string
{
    case Unavailable = 'unavailable';
    case WholesaleOnly = 'wholesale_only';
    case SoldOut = 'sold_out';
    case LowStock = 'low_stock';

    /** Short label shown on the cart line. */
    public function label(ProductVariant $variant): string
    {
        return match ($this) {
            self::Unavailable => __('No longer available'),
            self::WholesaleOnly => __('Wholesale accounts only'),
            self::SoldOut => __('Sold out'),
            self::LowStock => __('Only :count left', ['count' => $variant->stock]),
        };
    }
}
