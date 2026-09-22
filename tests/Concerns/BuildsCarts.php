<?php

namespace Tests\Concerns;

use App\Actions\Checkout\CheckoutDetails;
use App\Actions\Checkout\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Models\Cart;
use App\Models\Coupon;
use App\Models\Order;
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

    /** Switches on mobile money and card through the fake gateway. */
    protected function enableOnlinePayments(): void
    {
        config([
            'payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'fake'],
            'payments.methods.card' => ['enabled' => true, 'gateway' => 'fake'],
        ]);
    }

    /**
     * A real order, placed the way checkout places it: stock taken, payment attempt recorded.
     *
     * @param  array<int, array{0: ProductVariant, 1: int}>|null  $lines
     */
    protected function placedOrder(?array $lines = null, ?User $user = null, PaymentMethod $method = PaymentMethod::CashOnDelivery, ?Coupon $coupon = null): Order
    {
        $zone = ShippingZone::query()->where('name', 'Dar es Salaam')->first() ?? $this->darZone();
        $cart = $this->cartFor($user, $lines ?? [[$this->variant(), 1]], $coupon);

        return app(PlaceOrder::class)->handle($cart, new CheckoutDetails(
            name: 'Amina Juma',
            email: 'amina@example.com',
            phone: '+255 712 345 678',
            line1: 'Plot 12, Mikocheni B',
            line2: null,
            city: 'Dar es Salaam',
            region: 'Dar es Salaam',
            postalCode: null,
            shippingMethodId: $zone->methods()->where('name', 'Standard delivery')->value('id'),
            paymentMethod: $method,
        ), $user);
    }
}
