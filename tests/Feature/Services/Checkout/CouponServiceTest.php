<?php

namespace Tests\Feature\Services\Checkout;

use App\Enums\OrderStatus;
use App\Exceptions\CartException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Services\Checkout\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_finds_a_coupon_by_code_ignoring_case_and_spacing(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'WELCOME10']);

        $this->assertTrue((new CouponService)->find('  welcome10 ')->is($coupon));
        $this->assertNull((new CouponService)->find('NOSUCHCODE'));
    }

    public static function unusableCoupons(): array
    {
        return [
            'switched off' => [['is_active' => false], 50000, "That code isn't valid."],
            'not started' => [['starts_at' => '+1 day'], 50000, "That code isn't active yet."],
            'expired' => [['expires_at' => '-1 minute'], 50000, 'That code has expired.'],
            'fully redeemed' => [['usage_limit' => 5, 'used_count' => 5], 50000, 'That code has been fully redeemed.'],
            'below the minimum spend' => [['min_subtotal' => 50000], 49999, 'Spend at least TSh 50,000 to use that code.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    #[DataProvider('unusableCoupons')]
    public function test_explains_why_a_coupon_cannot_be_used(array $state, int $subtotal, string $message): void
    {
        foreach (['starts_at', 'expires_at'] as $date) {
            if (isset($state[$date])) {
                $state[$date] = now()->modify($state[$date]);
            }
        }

        $coupon = Coupon::factory()->create($state);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage($message);

        (new CouponService)->assertUsable($coupon, $subtotal);
    }

    public function test_accepts_a_coupon_that_meets_every_condition(): void
    {
        $coupon = Coupon::factory()->create([
            'min_subtotal' => 20000,
            'usage_limit' => 5,
            'used_count' => 4,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDay(),
        ]);

        (new CouponService)->assertUsable($coupon, 20000);

        $this->assertModelExists($coupon);
    }

    public function test_calculates_percentage_discounts_rounding_down(): void
    {
        $coupon = Coupon::factory()->percent(10)->create();

        $this->assertSame(3333, (new CouponService)->discountFor($coupon, 33339));
    }

    public function test_calculates_fixed_discounts(): void
    {
        $coupon = Coupon::factory()->fixed(5000)->create();

        $this->assertSame(5000, (new CouponService)->discountFor($coupon, 60000));
    }

    public function test_caps_a_discount_at_its_maximum(): void
    {
        $coupon = Coupon::factory()->percent(50)->create(['max_discount' => 15000]);

        $this->assertSame(15000, (new CouponService)->discountFor($coupon, 100000));
    }

    public function test_never_discounts_more_than_the_subtotal(): void
    {
        $coupon = Coupon::factory()->fixed(5000)->create();

        $this->assertSame(3000, (new CouponService)->discountFor($coupon, 3000));
    }

    public function test_limits_use_per_account(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        $user = User::factory()->create();
        Order::factory()->for($user)->create(['coupon_id' => $coupon->id]);

        $this->expectException(CartException::class);
        $this->expectExceptionMessage("You've already used that code.");

        (new CouponService)->assertUsable($coupon, 50000, $user);
    }

    public function test_limits_use_per_email_for_guests(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        Order::factory()->guest()->create(['coupon_id' => $coupon->id, 'customer_email' => 'amina@example.com']);

        $this->expectException(CartException::class);

        (new CouponService)->assertUsable($coupon, 50000, null, 'AMINA@example.com');
    }

    public function test_someone_else_using_the_code_does_not_count_against_you(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        Order::factory()->create(['coupon_id' => $coupon->id]);

        (new CouponService)->assertUsable($coupon, 50000, User::factory()->create(), 'other@example.com');

        $this->assertModelExists($coupon);
    }

    public function test_a_cancelled_order_gives_the_use_back(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        $user = User::factory()->create();
        Order::factory()->for($user)->status(OrderStatus::Cancelled)->create(['coupon_id' => $coupon->id]);

        (new CouponService)->assertUsable($coupon, 50000, $user);

        $this->assertModelExists($coupon);
    }

    public function test_the_per_user_limit_cannot_be_checked_without_knowing_who_is_buying(): void
    {
        $coupon = Coupon::factory()->create(['per_user_limit' => 1]);
        Order::factory()->create(['coupon_id' => $coupon->id]);

        (new CouponService)->assertUsable($coupon, 50000);

        $this->assertModelExists($coupon);
    }
}
