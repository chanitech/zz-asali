<?php

namespace Tests\Feature\Actions\Checkout;

use App\Actions\Checkout\CheckoutDetails;
use App\Actions\Checkout\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Setting;
use App\Models\ShippingZone;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\WholesalePrice;
use App\Notifications\NewOrderAlert;
use App\Notifications\OrderPlaced;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides  named CheckoutDetails arguments to change
     */
    private function details(ShippingZone $zone, array $overrides = [], string $method = 'Standard delivery'): CheckoutDetails
    {
        return new CheckoutDetails(...array_merge([
            'name' => 'Amina Juma',
            'email' => 'Amina@Example.com',
            'phone' => '+255 712 345 678',
            'line1' => 'Plot 12, Mikocheni B',
            'line2' => null,
            'city' => 'Dar es Salaam',
            'region' => 'Dar es Salaam',
            'postalCode' => null,
            'shippingMethodId' => $zone->methods()->where('name', $method)->value('id'),
            'paymentMethod' => PaymentMethod::CashOnDelivery,
        ], $overrides));
    }

    private function place(Cart $cart, CheckoutDetails $details, ?User $user = null): Order
    {
        return $this->app->make(PlaceOrder::class)->handle($cart, $details, $user);
    }

    public function test_turns_the_cart_into_a_pending_cash_on_delivery_order(): void
    {
        $zone = $this->darZone();
        $user = User::factory()->create();
        $honey = $this->variant(price: 30000, product: ['name' => 'Forest Honey']);
        $honey->update(['label' => '500g', 'sku' => 'GH-RAW-001']);
        $cart = $this->cartFor($user, [[$honey, 2]]);

        $order = $this->place($cart, $this->details($zone, ['notes' => 'Leave with the guard']), $user);

        $this->assertMatchesRegularExpression('/^'.config('shop.order_number_prefix').'-\d{4}-\d{6}$/', $order->number);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(PaymentMethod::CashOnDelivery, $order->payment_method);
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame('Amina Juma', $order->customer_name);
        $this->assertSame('amina@example.com', $order->customer_email);
        $this->assertSame('+255 712 345 678', $order->customer_phone);
        $this->assertSame('Leave with the guard', $order->notes);
        $this->assertSame('Standard delivery', $order->shipping_method_name);
        $this->assertSame('Plot 12, Mikocheni B', $order->shipping_address['line1']);
        $this->assertSame('Dar es Salaam', $order->shipping_address['region']);
        $this->assertNotNull($order->placed_at);
        $this->assertNull($order->expires_at);
    }

    public function test_totals_add_up_with_a_coupon_and_delivery(): void
    {
        $zone = $this->darZone();
        $coupon = Coupon::factory()->percent(10)->create(['max_discount' => 15000]);
        $cart = $this->cartFor(null, [[$this->variant(price: 30000), 2], [$this->variant(price: 25000), 1]], $coupon);

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame(85000, $order->subtotal);
        $this->assertSame(8500, $order->discount_total);
        $this->assertSame(5000, $order->shipping_total);
        $this->assertSame(0, $order->tax_total);
        $this->assertSame(81500, $order->total);
        $this->assertSame($coupon->code, $order->coupon_code);
        $this->assertSame($coupon->id, $order->coupon_id);
    }

    public function test_delivery_is_free_once_the_discounted_subtotal_reaches_the_threshold(): void
    {
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(price: 60000), 2]]);

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame(0, $order->shipping_total);
        $this->assertSame(120000, $order->total);
    }

    public function test_the_discount_can_push_delivery_back_below_the_free_threshold(): void
    {
        $zone = $this->darZone();
        $coupon = Coupon::factory()->fixed(30000)->create();
        $cart = $this->cartFor(null, [[$this->variant(price: 60000), 2]], $coupon);

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame(90000, $order->subtotal - $order->discount_total);
        $this->assertSame(5000, $order->shipping_total);
    }

    public function test_charges_tax_on_top_when_a_rate_is_set(): void
    {
        Setting::put('shop.tax_rate', 18);
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(price: 20000), 1]]);

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame(3600, $order->tax_total);
        $this->assertSame(20000 + 5000 + 3600, $order->total);
    }

    public function test_snapshots_each_line_so_later_catalogue_edits_do_not_change_it(): void
    {
        $zone = $this->darZone();
        $variant = $this->variant(price: 30000, product: ['name' => 'Forest Honey']);
        $variant->update(['label' => '500g', 'sku' => 'GH-RAW-001']);
        $cart = $this->cartFor(null, [[$variant, 2]]);

        $order = $this->place($cart, $this->details($zone));
        $variant->update(['price' => 99999, 'label' => 'renamed']);
        $variant->product->update(['name' => 'Renamed']);

        $item = $order->items()->sole();
        $this->assertSame('Forest Honey', $item->product_name);
        $this->assertSame('500g', $item->variant_label);
        $this->assertSame('GH-RAW-001', $item->sku);
        $this->assertSame(30000, $item->unit_price);
        $this->assertSame(2, $item->quantity);
        $this->assertSame(60000, $item->line_total);
        $this->assertSame($variant->id, $item->product_variant_id);
    }

    public function test_takes_the_stock_off_the_shelf_and_records_each_movement(): void
    {
        $zone = $this->darZone();
        $variant = $this->variant(stock: 10);
        $cart = $this->cartFor(null, [[$variant, 3]]);

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame(7, $variant->fresh()->stock);
        $movement = StockMovement::sole();
        $this->assertSame($variant->id, $movement->product_variant_id);
        $this->assertSame(-3, $movement->quantity_change);
        $this->assertSame(7, $movement->stock_after);
        $this->assertSame(StockReason::OrderPlaced, $movement->reason);
        $this->assertTrue($movement->reference->is($order));
    }

    public function test_records_the_order_history_a_pending_cash_payment_and_empties_the_cart(): void
    {
        $zone = $this->darZone();
        $variant = $this->variant();
        $cart = $this->cartFor(null, [[$variant, 1]]);

        $order = $this->place($cart, $this->details($zone));

        $history = $order->statusHistory()->sole();
        $this->assertNull($history->from_status);
        $this->assertSame(OrderStatus::Pending, $history->to_status);

        $payment = $order->payments()->sole();
        $this->assertSame('cod', $payment->gateway);
        $this->assertSame(PaymentMethod::CashOnDelivery, $payment->method);
        $this->assertSame(PaymentStatus::Pending, $payment->status);
        $this->assertSame($order->total, $payment->amount);
        $this->assertSame($order->number.'-1', $payment->reference);

        $this->assertModelMissing($cart);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_records_the_shoppers_language_so_their_emails_use_it_while_the_shop_alert_stays_english(): void
    {
        Notification::fake();
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);
        app()->setLocale('sw');

        $order = $this->place($cart, $this->details($zone));

        $this->assertSame('sw', $order->locale);
        Notification::assertSentTo($order, OrderPlaced::class, fn ($notification, $channels, $notifiable, $locale) => $locale === 'sw');
        Notification::assertSentOnDemand(NewOrderAlert::class, fn ($notification, $channels, $notifiable, $locale) => $locale === 'en');
    }

    public function test_counts_the_coupon_use(): void
    {
        $zone = $this->darZone();
        $coupon = Coupon::factory()->create(['used_count' => 2]);
        $cart = $this->cartFor(null, [[$this->variant(), 1]], $coupon);

        $this->place($cart, $this->details($zone));

        $this->assertSame(3, $coupon->fresh()->used_count);
    }

    public function test_approved_wholesale_accounts_pay_tier_prices_and_the_order_is_marked_wholesale(): void
    {
        $zone = $this->darZone();
        $user = User::factory()->wholesale()->create();
        $variant = $this->variant(price: 10000, stock: 100);
        WholesalePrice::create(['product_variant_id' => $variant->id, 'min_quantity' => 12, 'price' => 9000]);
        $cart = $this->cartFor($user, [[$variant, 12]]);

        $order = $this->place($cart, $this->details($zone), $user);

        $this->assertSame(9000, $order->items()->sole()->unit_price);
        $this->assertSame(108000, $order->subtotal);
        $this->assertTrue($order->is_wholesale);
    }

    public function test_the_first_saved_address_becomes_the_default_and_is_not_duplicated(): void
    {
        $zone = $this->darZone();
        $user = User::factory()->create();
        $details = $this->details($zone, ['saveAddress' => true]);

        $this->place($this->cartFor($user, [[$this->variant(), 1]]), $details, $user);
        $this->place($this->cartFor($user, [[$this->variant(), 1]]), $details, $user);

        $address = $user->addresses()->sole();
        $this->assertTrue($address->is_default);
        $this->assertSame('Plot 12, Mikocheni B', $address->line1);
        $this->assertSame('Amina Juma', $address->recipient_name);
    }

    public function test_does_not_save_an_address_unless_asked_or_for_guests(): void
    {
        $zone = $this->darZone();
        $user = User::factory()->create();

        $this->place($this->cartFor($user, [[$this->variant(), 1]]), $this->details($zone, ['saveAddress' => false]), $user);
        $this->place($this->cartFor(null, [[$this->variant(), 1]]), $this->details($zone, ['saveAddress' => true]));

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_a_failure_part_way_leaves_no_trace(): void
    {
        $zone = $this->darZone();
        $plenty = $this->variant(stock: 5);
        $scarce = $this->variant(stock: 1, product: ['name' => 'Scarce Honey']);
        $scarce->update(['label' => '250g']);
        $coupon = Coupon::factory()->create(['used_count' => 0]);
        $cart = $this->cartFor(null, [[$plenty, 2], [$scarce, 3]], $coupon);

        try {
            $this->place($cart, $this->details($zone));
            $this->fail('Expected a CheckoutException.');
        } catch (CheckoutException $e) {
            $this->assertSame('Sorry, only 1 of Scarce Honey (250g) are left. Please update your cart.', $e->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('payments', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(5, $plenty->fresh()->stock);
        $this->assertSame(1, $scarce->fresh()->stock);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertModelExists($cart);
        $this->assertDatabaseCount('cart_items', 2);
    }

    public function test_two_shoppers_cannot_both_buy_the_last_one(): void
    {
        $zone = $this->darZone();
        $last = $this->variant(stock: 1, product: ['name' => 'Last Jar']);
        $last->update(['label' => '1kg']);
        $first = $this->cartFor(null, [[$last, 1]]);
        $second = $this->cartFor(null, [[$last, 1]]);

        $this->place($first, $this->details($zone));

        try {
            $this->place($second, $this->details($zone));
            $this->fail('Expected a CheckoutException.');
        } catch (CheckoutException $e) {
            $this->assertSame('Sorry, Last Jar (1kg) just sold out. Please update your cart.', $e->getMessage());
        }

        $this->assertSame(0, $last->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_placing_the_same_cart_twice_creates_one_order(): void
    {
        $zone = $this->darZone();
        $variant = $this->variant(stock: 10);
        $cart = $this->cartFor(null, [[$variant, 2]]);
        $details = $this->details($zone);

        $this->place($cart, $details);

        try {
            $this->place($cart, $details);
            $this->fail('Expected a CheckoutException.');
        } catch (CheckoutException $e) {
            $this->assertSame('Your cart is empty.', $e->getMessage());
        }

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(8, $variant->fresh()->stock);
    }

    public function test_rejects_an_empty_cart(): void
    {
        $zone = $this->darZone();

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage('Your cart is empty.');

        $this->place($this->cartFor(null, []), $this->details($zone));
    }

    public static function unbuyableLines(): array
    {
        return [
            'product switched off' => [['is_active' => false], 'is no longer available. Please update your cart.'],
            'wholesale only' => [['is_wholesale_only' => true], 'is for approved wholesale accounts only.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $product
     */
    #[DataProvider('unbuyableLines')]
    public function test_rejects_a_line_that_can_no_longer_be_bought(array $product, string $reason): void
    {
        $zone = $this->darZone();
        $variant = $this->variant(product: $product + ['name' => 'Odd Honey']);
        $cart = $this->cartFor(null, [[$variant, 1]]);

        try {
            $this->place($cart, $this->details($zone));
            $this->fail('Expected a CheckoutException.');
        } catch (CheckoutException $e) {
            $this->assertStringContainsString('Odd Honey', $e->getMessage());
            $this->assertStringContainsString($reason, $e->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_rejects_a_line_whose_category_was_switched_off_after_it_was_added(): void
    {
        $zone = $this->darZone();
        $category = Category::factory()->create();
        $cart = $this->cartFor(null, [[$this->variant(product: ['category_id' => $category->id]), 1]]);
        $category->update(['is_active' => false]);

        $this->expectException(CheckoutException::class);

        $this->place($cart, $this->details($zone));
    }

    public function test_rejects_a_delivery_method_that_does_not_serve_the_region(): void
    {
        $dar = $this->darZone();
        $this->restZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage("That delivery option isn't available for Arusha. Please choose another.");

        $this->place($cart, $this->details($dar, ['region' => 'Arusha', 'city' => 'Arusha']));
    }

    public function test_a_named_zone_method_cannot_be_used_from_outside_its_zone_via_the_catch_all(): void
    {
        $this->darZone();
        $rest = $this->restZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->expectException(CheckoutException::class);

        $this->place($cart, $this->details($rest, method: 'Bus parcel'));
    }

    public static function brokenDeliveryChoices(): array
    {
        return [
            'method that does not exist' => [fn () => 999999],
            'method switched off' => [fn (ShippingZone $zone) => $zone->methods()->where('name', 'Express delivery')->tap(fn ($q) => $q->update(['is_active' => false]))->value('id')],
        ];
    }

    #[DataProvider('brokenDeliveryChoices')]
    public function test_rejects_a_delivery_method_that_cannot_be_used(\Closure $choose): void
    {
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage("That delivery option isn't available");

        $this->place($cart, $this->details($zone, ['shippingMethodId' => $choose($zone)]));
    }

    public function test_rejects_a_coupon_that_ran_out_while_the_shopper_was_checking_out(): void
    {
        $zone = $this->darZone();
        $coupon = Coupon::factory()->create(['usage_limit' => 1, 'used_count' => 1]);
        $cart = $this->cartFor(null, [[$this->variant(), 1]], $coupon);

        try {
            $this->place($cart, $this->details($zone));
            $this->fail('Expected a CheckoutException.');
        } catch (CheckoutException $e) {
            $this->assertSame('Your discount code could not be applied. That code has been fully redeemed.', $e->getMessage());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_enforces_a_per_customer_coupon_limit_by_email_for_guests(): void
    {
        $zone = $this->darZone();
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        Order::factory()->guest()->create(['coupon_id' => $coupon->id, 'customer_email' => 'amina@example.com']);
        $cart = $this->cartFor(null, [[$this->variant(), 1]], $coupon);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage("You've already used that code.");

        $this->place($cart, $this->details($zone, ['email' => 'AMINA@example.com']));
    }

    public function test_rejects_a_payment_method_that_is_switched_off(): void
    {
        $zone = $this->darZone();
        $cart = $this->cartFor(null, [[$this->variant(), 1]]);

        $this->expectException(CheckoutException::class);
        $this->expectExceptionMessage('That payment method is not available.');

        $this->place($cart, $this->details($zone, ['paymentMethod' => PaymentMethod::Card]));
    }

    public function test_the_shipping_address_snapshot_is_independent_of_the_address_book(): void
    {
        $zone = $this->darZone();
        $user = User::factory()->create();
        $cart = $this->cartFor($user, [[$this->variant(), 1]]);

        $order = $this->place($cart, $this->details($zone, ['saveAddress' => true]), $user);
        $user->addresses()->sole()->update(['line1' => 'Somewhere else']);

        $this->assertSame('Plot 12, Mikocheni B', $order->fresh()->shipping_address['line1']);
    }
}
