<?php

namespace Tests\Concerns;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Models\User;

/**
 * Small builders for cart and checkout tests. Each test still creates its own records by calling these.
 */
trait BuildsCarts
{
    /** An active, in-stock variant of a new product. */
    protected function variant(int $price = 10000, int $stock = 20, array $product = []): ProductVariant
    {
        return ProductVariant::factory()
            ->for(Product::factory()->state($product))
            ->priced($price, $stock)
            ->create();
    }

    /**
     * A new cart holding the given variants.
     *
     * @param  array<int, array{0: ProductVariant, 1: int}>  $lines
     */
    protected function cartFor(?User $user, array $lines, ?Coupon $coupon = null): Cart
    {
        $cart = $user ? Cart::factory()->forUser($user)->create() : Cart::factory()->create();

        foreach ($lines as [$variant, $quantity]) {
            $cart->items()->create(['product_variant_id' => $variant->id, 'quantity' => $quantity]);
        }

        if ($coupon) {
            $cart->update(['coupon_id' => $coupon->id]);
        }

        return $cart;
    }

    /** Dar es Salaam: standard delivery (free from TSh 100,000) and express. */
    protected function darZone(): ShippingZone
    {
        return ShippingZone::factory()
            ->covering('Dar es Salaam')
            ->withMethod('Standard delivery', 5000, freeOver: 100000)
            ->withMethod('Express delivery', 10000)
            ->create(['name' => 'Dar es Salaam', 'sort_order' => 1]);
    }

    /** Everywhere else: one bus parcel method. */
    protected function restZone(): ShippingZone
    {
        return ShippingZone::factory()
            ->withMethod('Bus parcel', 12000)
            ->create(['name' => 'Rest of Tanzania', 'sort_order' => 2]);
    }
}
