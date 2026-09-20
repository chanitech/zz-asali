<?php

namespace App\Services\Pricing;

use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Models\WholesalePrice;
use Illuminate\Support\Collection;

class PriceCalculator
{
    /**
     * Wholesale tiers that actually undercut the shelf price, lowest minimum quantity first.
     * The variant's wholesalePrices must be loaded.
     *
     * @return Collection<int, WholesalePrice>
     */
    public function tiers(ProductVariant $variant): Collection
    {
        return $variant->wholesalePrices
            ->filter(fn (WholesalePrice $tier) => $tier->price < $variant->price)
            ->sortBy('min_quantity')
            ->values();
    }

    /**
     * Price of one unit when buying $quantity of the variant. Only approved wholesale
     * accounts get tier prices.
     */
    public function unitPrice(ProductVariant $variant, int $quantity, ?User $user): int
    {
        if ($user?->isWholesale()) {
            $tier = $this->tiers($variant)->where('min_quantity', '<=', $quantity)->sortByDesc('min_quantity')->first();

            if ($tier !== null) {
                return $tier->price;
            }
        }

        return $variant->price;
    }

    public function taxRate(): float
    {
        return (float) Setting::value('shop.tax_rate', config('shop.tax_rate'));
    }

    /**
     * Tax is charged on top of the discounted subtotal; shipping is not taxed.
     */
    public function totals(int $subtotal, int $discount, int $shipping): OrderTotals
    {
        $tax = (int) round(max(0, $subtotal - $discount) * $this->taxRate() / 100);

        return new OrderTotals($subtotal, $discount, $shipping, $tax);
    }
}
