<?php

namespace Tests\Feature\Services\Pricing;

use App\Enums\WholesaleStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Models\WholesalePrice;
use App\Services\Pricing\PriceCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PriceCalculatorTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<int, array{0: int, 1: int}>  $tiers  [minimum quantity, price] pairs
     */
    private function variantWithTiers(int $price, array $tiers): ProductVariant
    {
        $variant = ProductVariant::factory()->for(Product::factory())->priced($price)->create();

        foreach ($tiers as [$minimum, $tierPrice]) {
            WholesalePrice::create(['product_variant_id' => $variant->id, 'min_quantity' => $minimum, 'price' => $tierPrice]);
        }

        return $variant->load('wholesalePrices');
    }

    public function test_retail_shoppers_and_guests_always_pay_the_shelf_price(): void
    {
        $variant = $this->variantWithTiers(10000, [[12, 9000]]);
        $calculator = new PriceCalculator;

        $this->assertSame(10000, $calculator->unitPrice($variant, 50, null));
        $this->assertSame(10000, $calculator->unitPrice($variant, 50, User::factory()->create()));
    }

    public function test_approved_wholesale_accounts_get_the_highest_tier_they_qualify_for(): void
    {
        $variant = $this->variantWithTiers(10000, [[12, 9000], [48, 8000]]);
        $wholesaler = User::factory()->wholesale()->create();
        $calculator = new PriceCalculator;

        $this->assertSame(10000, $calculator->unitPrice($variant, 11, $wholesaler));
        $this->assertSame(9000, $calculator->unitPrice($variant, 12, $wholesaler));
        $this->assertSame(9000, $calculator->unitPrice($variant, 47, $wholesaler));
        $this->assertSame(8000, $calculator->unitPrice($variant, 48, $wholesaler));
    }

    public function test_pending_wholesale_applicants_pay_the_shelf_price(): void
    {
        $variant = $this->variantWithTiers(10000, [[12, 9000]]);
        $applicant = User::factory()->wholesale(WholesaleStatus::Pending)->create();

        $this->assertSame(10000, (new PriceCalculator)->unitPrice($variant, 100, $applicant));
    }

    public function test_ignores_tiers_that_do_not_undercut_the_shelf_price(): void
    {
        $variant = $this->variantWithTiers(10000, [[5, 10000], [10, 12000], [20, 9500]]);
        $calculator = new PriceCalculator;

        $this->assertSame([20], $calculator->tiers($variant)->pluck('min_quantity')->all());
        $this->assertSame(10000, $calculator->unitPrice($variant, 10, User::factory()->wholesale()->create()));
    }

    public function test_adds_no_tax_when_the_rate_is_zero(): void
    {
        $totals = (new PriceCalculator)->totals(50000, 5000, 4000);

        $this->assertSame(0, $totals->tax);
        $this->assertSame(49000, $totals->total());
    }

    public function test_taxes_the_discounted_subtotal_but_not_delivery(): void
    {
        Setting::put('shop.tax_rate', 18);

        $totals = (new PriceCalculator)->totals(100000, 10000, 5000);

        $this->assertSame(16200, $totals->tax);
        $this->assertSame(111200, $totals->total());
    }

    public function test_rounds_tax_to_the_nearest_unit(): void
    {
        Setting::put('shop.tax_rate', 18);

        $this->assertSame(1800, (new PriceCalculator)->totals(10001, 0, 0)->tax);
    }

    public function test_the_tax_rate_setting_overrides_the_config_default(): void
    {
        config(['shop.tax_rate' => 5]);
        $this->assertSame(5.0, (new PriceCalculator)->taxRate());

        Setting::put('shop.tax_rate', 18);
        $this->assertSame(18.0, (new PriceCalculator)->taxRate());
    }
}
