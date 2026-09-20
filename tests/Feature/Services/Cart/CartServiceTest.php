<?php

namespace Tests\Feature\Services\Cart;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\User;
use App\Models\WholesalePrice;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cookie;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    /** A fresh instance, as the next request would get. */
    private function service(): CartService
    {
        $this->app->forgetScopedInstances();

        return $this->app->make(CartService::class);
    }

    public function test_adding_as_a_guest_starts_a_cart_and_hands_out_a_cookie(): void
    {
        $variant = $this->variant();

        $cart = $this->service();
        $cart->add($variant, 2);

        $stored = Cart::sole();
        $this->assertNull($stored->user_id);
        $this->assertSame(40, strlen($stored->token));
        $this->assertTrue(Cookie::hasQueued(CartService::COOKIE));
        $this->assertSame(2, $cart->count());
        $this->assertDatabaseHas('cart_items', ['cart_id' => $stored->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
    }

    public function test_a_returning_guest_is_recognised_by_the_cookie(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(), 3]]);
        request()->cookies->set(CartService::COOKIE, $cart->token);

        $this->assertSame(3, $this->service()->count());
    }

    public function test_a_guest_cookie_never_opens_an_accounts_cart(): void
    {
        $owner = User::factory()->create();
        $cart = $this->cartFor($owner, [[$this->variant(), 3]]);
        $cart->forceFill(['token' => 'stolen-token'])->save();
        request()->cookies->set(CartService::COOKIE, 'stolen-token');

        $this->assertSame(0, $this->service()->count());
    }

    public function test_a_signed_in_shopper_keeps_one_cart_on_their_account(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $variant = $this->variant();

        $this->service()->add($variant);
        $this->service()->add($variant);

        $this->assertSame(1, Cart::where('user_id', $user->id)->count());
        $this->assertSame(2, $this->service()->count());
        $this->assertFalse(Cookie::hasQueued(CartService::COOKIE));
    }

    public function test_adding_the_same_variant_again_raises_the_quantity(): void
    {
        $variant = $this->variant();
        $cart = $this->service();

        $cart->add($variant, 2);
        $cart->add($variant, 3);

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 5]);
    }

    public function test_refuses_a_sold_out_variant_with_its_name_and_adds_nothing(): void
    {
        $variant = $this->variant(stock: 0, product: ['name' => 'Acacia Honey']);
        $variant->update(['label' => '500g']);

        try {
            $this->service()->add($variant);
            $this->fail('Expected a CartException.');
        } catch (CartException $e) {
            $this->assertSame('Sorry, Acacia Honey (500g) is sold out.', $e->getMessage());
        }

        $this->assertDatabaseCount('cart_items', 0);
    }

    public static function unavailableProducts(): array
    {
        return [
            'product switched off' => [fn () => ['is_active' => false]],
            'category switched off' => [fn () => ['category_id' => Category::factory()->inactive()->create()->id]],
        ];
    }

    #[DataProvider('unavailableProducts')]
    public function test_refuses_products_that_shoppers_cannot_see(\Closure $product): void
    {
        $variant = $this->variant(product: $product());

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Sorry, that product is no longer available.');

        $this->service()->add($variant);
    }

    public function test_refuses_a_variant_that_is_switched_off(): void
    {
        $variant = $this->variant();
        $variant->update(['is_active' => false]);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Sorry, that product is no longer available.');

        $this->service()->add($variant);
    }

    public function test_wholesale_only_products_go_to_approved_accounts_only(): void
    {
        $variant = $this->variant(product: ['is_wholesale_only' => true]);

        try {
            $this->service()->add($variant);
            $this->fail('Expected a CartException for a guest.');
        } catch (CartException $e) {
            $this->assertSame('This product is for approved wholesale accounts only.', $e->getMessage());
        }

        $this->actingAs(User::factory()->wholesale()->create());
        $this->service()->add($variant, 4);

        $this->assertSame(4, $this->service()->count());
    }

    public function test_cannot_add_more_than_the_stock_on_hand(): void
    {
        $variant = $this->variant(stock: 3);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Only 3 left in stock.');

        $this->service()->add($variant, 5);
    }

    public function test_explains_the_limit_when_the_cart_already_holds_some(): void
    {
        $variant = $this->variant(stock: 3);
        $cart = $this->service();
        $cart->add($variant, 2);

        try {
            $cart->add($variant, 2);
            $this->fail('Expected a CartException.');
        } catch (CartException $e) {
            $this->assertSame('You already have 2 in your cart, and only 3 are in stock.', $e->getMessage());
        }

        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $variant->id, 'quantity' => 2]);
    }

    public function test_cannot_add_more_than_ninety_nine_of_one_item(): void
    {
        $variant = $this->variant(stock: 500);
        $cart = $this->service();
        $cart->add($variant, 99);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('You can order up to 99 of one item.');

        $cart->add($variant);
    }

    public function test_counts_units_across_all_lines_and_is_zero_without_a_cart(): void
    {
        $this->assertSame(0, $this->service()->count());

        $cart = $this->service();
        $cart->add($this->variant(), 2);
        $cart->add($this->variant(), 3);

        $this->assertSame(5, $cart->count());
    }

    public function test_setting_a_quantity_updates_the_line(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartFor($user, [[$this->variant(stock: 10), 1]]);
        $item = $cart->items()->first();

        $notice = $this->service()->setQuantity($item->id, 4);

        $this->assertNull($notice);
        $this->assertSame(4, $item->fresh()->quantity);
    }

    public function test_setting_a_quantity_above_stock_clamps_it_and_says_so(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = $this->cartFor($user, [[$this->variant(stock: 3), 1]])->items()->first();

        $notice = $this->service()->setQuantity($item->id, 8);

        $this->assertSame('Only 3 left in stock.', $notice);
        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_setting_zero_removes_the_line(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $item = $this->cartFor($user, [[$this->variant(), 2]])->items()->first();

        $this->service()->setQuantity($item->id, 0);

        $this->assertModelMissing($item);
    }

    public function test_cannot_change_or_remove_a_line_in_someone_elses_cart(): void
    {
        $mine = User::factory()->create();
        $this->actingAs($mine);
        $this->cartFor($mine, [[$this->variant(), 1]]);
        $theirs = $this->cartFor(User::factory()->create(), [[$this->variant(), 2]])->items()->first();

        $this->service()->setQuantity($theirs->id, 9);
        $this->service()->remove($theirs->id);

        $this->assertModelExists($theirs);
        $this->assertSame(2, $theirs->fresh()->quantity);
    }

    public function test_removing_a_line_leaves_the_others(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartFor($user, [[$this->variant(), 1], [$this->variant(), 1]]);
        [$first, $second] = $cart->items()->orderBy('id')->get();

        $this->service()->remove($first->id);

        $this->assertModelMissing($first);
        $this->assertModelExists($second);
    }

    public function test_summarises_lines_at_current_prices(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->cartFor($user, [[$this->variant(price: 30000), 2], [$this->variant(price: 25000), 1]]);

        $summary = $this->service()->summary();

        $this->assertSame([60000, 25000], $summary->lines->map->total()->all());
        $this->assertSame(85000, $summary->subtotal);
        $this->assertSame(3, $summary->itemCount());
        $this->assertTrue($summary->canCheckout());
    }

    public function test_an_empty_summary_cannot_check_out(): void
    {
        $summary = $this->service()->summary();

        $this->assertTrue($summary->isEmpty());
        $this->assertFalse($summary->canCheckout());
    }

    public function test_prices_lines_at_the_wholesale_tier_for_approved_accounts(): void
    {
        $user = User::factory()->wholesale()->create();
        $this->actingAs($user);
        $variant = $this->variant(price: 10000, stock: 100);
        WholesalePrice::create(['product_variant_id' => $variant->id, 'min_quantity' => 12, 'price' => 9000]);
        $this->cartFor($user, [[$variant, 12]]);

        $line = $this->service()->summary()->lines->sole();

        $this->assertSame(9000, $line->unitPrice);
        $this->assertSame(108000, $line->total());
    }

    public function test_flags_lines_that_cannot_be_bought_and_blocks_checkout(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $variant = $this->variant(stock: 5);
        $this->cartFor($user, [[$variant, 4]]);
        $variant->update(['stock' => 2]);

        $summary = $this->service()->summary();

        $this->assertSame('Only 2 left', $summary->lines->sole()->issue->label($variant->fresh()));
        $this->assertFalse($summary->canCheckout());
    }

    public function test_applying_a_coupon_discounts_the_summary(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->cartFor($user, [[$this->variant(price: 20000), 2]]);
        Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);

        $coupon = $this->service()->applyCoupon('welcome10');

        $summary = $this->service()->summary();
        $this->assertSame('WELCOME10', $coupon->code);
        $this->assertSame(4000, $summary->discount);
        $this->assertSame(36000, $summary->discountedSubtotal());
    }

    public static function couponMistakes(): array
    {
        return [
            'blank' => ['', 'Enter a discount code.'],
            'unknown' => ['NOSUCHCODE', "That code isn't valid."],
        ];
    }

    #[DataProvider('couponMistakes')]
    public function test_rejects_a_blank_or_unknown_code(string $code, string $message): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->cartFor($user, [[$this->variant(), 1]]);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage($message);

        $this->service()->applyCoupon($code);
    }

    public function test_rejects_a_code_when_the_cart_is_empty(): void
    {
        Coupon::factory()->create(['code' => 'WELCOME10']);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage('Add something to your cart first.');

        $this->service()->applyCoupon('WELCOME10');
    }

    public function test_rejects_a_code_below_its_minimum_spend_and_attaches_nothing(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cart = $this->cartFor($user, [[$this->variant(price: 10000), 1]]);
        Coupon::factory()->create(['code' => 'BIGSPEND', 'min_subtotal' => 50000]);

        try {
            $this->service()->applyCoupon('BIGSPEND');
            $this->fail('Expected a CartException.');
        } catch (CartException $e) {
            $this->assertSame('Spend at least TSh 50,000 to use that code.', $e->getMessage());
        }

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_removing_a_coupon_restores_the_full_price(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $coupon = Coupon::factory()->percent(10)->create();
        $this->cartFor($user, [[$this->variant(price: 20000), 1]], $coupon);

        $this->service()->removeCoupon();

        $this->assertSame(0, $this->service()->summary()->discount);
        $this->assertNull($this->service()->summary()->coupon);
    }

    public function test_drops_a_coupon_that_stops_qualifying_and_says_why(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'WELCOME10', 'min_subtotal' => 50000]);
        $cart = $this->cartFor($user, [[$this->variant(price: 30000), 2]], $coupon);
        $item = $cart->items()->first();

        $this->service()->setQuantity($item->id, 1);
        $summary = $this->service()->summary();

        $this->assertNull($summary->coupon);
        $this->assertSame(0, $summary->discount);
        $this->assertSame('WELCOME10 was removed. Spend at least TSh 50,000 to use that code.', $summary->couponNotice);
        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_reconcile_trims_lines_to_stock_and_removes_what_cannot_be_bought(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $scarce = $this->variant(stock: 6, product: ['name' => 'Scarce Honey']);
        $gone = $this->variant(stock: 6, product: ['name' => 'Gone Honey']);
        $fine = $this->variant(stock: 6, product: ['name' => 'Fine Honey']);
        $cart = $this->cartFor($user, [[$scarce, 5], [$gone, 2], [$fine, 2]]);
        $scarce->update(['stock' => 3]);
        $gone->update(['stock' => 0]);

        $notices = $this->service()->reconcile();

        $this->assertCount(2, $notices);
        $this->assertStringContainsString('We reduced Scarce Honey', $notices[0]);
        $this->assertStringContainsString('to 3', $notices[0]);
        $this->assertStringContainsString('Gone Honey', $notices[1]);
        $this->assertSame(3, $cart->items()->where('product_variant_id', $scarce->id)->value('quantity'));
        $this->assertDatabaseMissing('cart_items', ['product_variant_id' => $gone->id]);
        $this->assertSame(2, $cart->items()->where('product_variant_id', $fine->id)->value('quantity'));
    }

    public function test_reconcile_leaves_a_healthy_cart_alone(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->cartFor($user, [[$this->variant(), 2]]);

        $this->assertSame([], $this->service()->reconcile());
    }

    public function test_signing_in_moves_the_guest_cart_into_the_account_cart(): void
    {
        $user = User::factory()->create();
        $shared = $this->variant(stock: 200);
        $onlyGuest = $this->variant();
        $onlyUser = $this->variant();
        $accountCart = $this->cartFor($user, [[$shared, 2], [$onlyUser, 1]]);
        $guestCart = $this->cartFor(null, [[$shared, 3], [$onlyGuest, 4]]);

        $this->service()->mergeGuestCart($user, $guestCart->token);

        $quantities = $accountCart->items()->orderBy('product_variant_id')->pluck('quantity', 'product_variant_id')->all();
        $this->assertSame([$shared->id => 5, $onlyGuest->id => 4, $onlyUser->id => 1], $quantities);
        $this->assertModelMissing($guestCart);
        $this->assertDatabaseCount('cart_items', 3);
    }

    public function test_a_merged_line_never_exceeds_the_line_maximum(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 500);
        $accountCart = $this->cartFor($user, [[$variant, 90]]);
        $guestCart = $this->cartFor(null, [[$variant, 50]]);

        $this->service()->mergeGuestCart($user, $guestCart->token);

        $this->assertSame(99, $accountCart->items()->sole()->quantity);
    }

    public function test_the_guest_coupon_carries_over_only_when_the_account_has_none(): void
    {
        $guestCoupon = Coupon::factory()->create();
        $accountCoupon = Coupon::factory()->create();
        $variant = $this->variant();

        $without = User::factory()->create();
        $this->cartFor($without, [[$variant, 1]]);
        $this->service()->mergeGuestCart($without, $this->cartFor(null, [[$variant, 1]], $guestCoupon)->token);

        $with = User::factory()->create();
        $withCart = $this->cartFor($with, [[$variant, 1]], $accountCoupon);
        $this->service()->mergeGuestCart($with, $this->cartFor(null, [[$variant, 1]], $guestCoupon)->token);

        $this->assertSame($guestCoupon->id, Cart::where('user_id', $without->id)->value('coupon_id'));
        $this->assertSame($accountCoupon->id, $withCart->fresh()->coupon_id);
    }

    public function test_merging_an_unknown_token_changes_nothing(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user, [[$this->variant(), 2]]);

        $this->service()->mergeGuestCart($user, 'no-such-token');

        $this->assertSame(2, $cart->items()->sole()->quantity);
    }
}
