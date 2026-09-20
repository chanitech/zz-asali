<?php

namespace Tests\Feature\Shop;

use App\Enums\CouponType;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_slugs_are_generated_and_kept_unique(): void
    {
        $first = Product::factory()->create(['name' => 'Forest Honey']);
        $second = Product::factory()->create(['name' => 'Forest Honey']);

        $this->assertSame('forest-honey', $first->slug);
        $this->assertSame('forest-honey-2', $second->slug);
    }

    public function test_soft_deleted_products_still_reserve_their_slug(): void
    {
        Product::factory()->create(['name' => 'Forest Honey'])->delete();

        $this->assertSame('forest-honey-2', Product::factory()->create(['name' => 'Forest Honey'])->slug);
    }

    public function test_an_explicit_slug_is_not_overwritten(): void
    {
        $product = Product::factory()->create(['name' => 'Forest Honey', 'slug' => 'custom-slug']);

        $this->assertSame('custom-slug', $product->slug);
    }

    public function test_active_scope_hides_inactive_products_and_inactive_categories(): void
    {
        $visible = Product::factory()->create();
        Product::factory()->inactive()->create();
        Product::factory()->for(Category::factory()->inactive())->create();

        $this->assertSame([$visible->id], Product::active()->pluck('id')->all());
    }

    public function test_price_from_uses_the_cheapest_active_variant(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->priced(30000)->create();
        ProductVariant::factory()->for($product)->priced(9000)->create();
        ProductVariant::factory()->for($product)->priced(1000)->create(['is_active' => false]);

        $this->assertSame(9000, $product->load('variants')->price_from);
    }

    public function test_product_is_out_of_stock_when_no_active_variant_has_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->outOfStock()->create();
        ProductVariant::factory()->for($product)->create(['is_active' => false, 'stock' => 50]);

        $this->assertFalse($product->load('variants')->in_stock);
        $this->assertSame(0, Product::available()->count());

        ProductVariant::factory()->for($product)->create(['stock' => 1]);

        $this->assertTrue($product->load('variants')->in_stock);
        $this->assertSame(1, Product::available()->count());
    }

    public function test_variant_stock_and_sale_flags(): void
    {
        $this->assertTrue(ProductVariant::factory()->lowStock()->make()->isLowStock());
        $this->assertFalse(ProductVariant::factory()->outOfStock()->make()->isLowStock());
        $this->assertFalse(ProductVariant::factory()->make(['stock' => 50])->isLowStock());
        $this->assertTrue(ProductVariant::factory()->make(['price' => 8000, 'compare_at_price' => 10000])->isOnSale());
        $this->assertFalse(ProductVariant::factory()->make(['price' => 8000, 'compare_at_price' => null])->isOnSale());
    }

    public function test_only_approved_reviews_count_towards_the_rating(): void
    {
        $product = Product::factory()->create();

        Review::factory()->for($product)->create(['rating' => 5]);
        Review::factory()->for($product)->create(['rating' => 4]);
        Review::factory()->for($product)->pending()->create(['rating' => 1]);

        $product->refresh();

        $this->assertSame(4.5, $product->rating_average);
        $this->assertSame(2, $product->rating_count);
    }

    public function test_approving_or_deleting_a_review_updates_the_rating(): void
    {
        $product = Product::factory()->create();
        $review = Review::factory()->for($product)->pending()->create(['rating' => 2]);

        $this->assertSame(0, $product->fresh()->rating_count);

        $review->moderate(ReviewStatus::Approved);
        $this->assertSame(2.0, $product->fresh()->rating_average);

        $review->delete();
        $this->assertSame(0, $product->fresh()->rating_count);
    }

    public function test_customers_cannot_set_review_status_through_mass_assignment(): void
    {
        $review = Review::create([
            'product_id' => Product::factory()->create()->id,
            'user_id' => User::factory()->create()->id,
            'rating' => 5,
            'body' => 'Great',
            'status' => 'approved',
            'is_verified_purchase' => true,
        ])->fresh();

        $this->assertSame(ReviewStatus::Pending, $review->status);
        $this->assertFalse($review->is_verified_purchase);
    }

    public function test_a_customer_can_review_a_product_only_once(): void
    {
        $review = Review::factory()->create();

        $this->expectException(QueryException::class);

        Review::factory()->create(['product_id' => $review->product_id, 'user_id' => $review->user_id]);
    }

    public function test_shipping_zone_matching(): void
    {
        $dar = new ShippingZone(['regions' => ['Dar es Salaam']]);
        $rest = new ShippingZone(['regions' => null]);

        $this->assertTrue($dar->covers('  dar es salaam '));
        $this->assertFalse($dar->covers('Arusha'));
        $this->assertFalse($dar->covers(null));
        $this->assertTrue($rest->isCatchAll());
        $this->assertTrue($rest->covers('Arusha'));
    }

    public function test_shipping_becomes_free_at_the_threshold(): void
    {
        $method = new ShippingMethod(['rate' => 5000, 'free_over' => 100000]);

        $this->assertSame(5000, $method->costFor(99999));
        $this->assertSame(0, $method->costFor(100000));
        $this->assertSame(5000, (new ShippingMethod(['rate' => 5000, 'free_over' => null]))->costFor(9_999_999));
    }

    public function test_coupon_codes_are_normalised_and_scoped_by_date(): void
    {
        $coupon = Coupon::factory()->create(['code' => '  welcome10 ']);
        Coupon::factory()->expired()->create();
        Coupon::factory()->create(['is_active' => false]);
        Coupon::factory()->create(['starts_at' => now()->addDay()]);

        $this->assertSame('WELCOME10', $coupon->code);
        $this->assertSame(CouponType::Percent, $coupon->type);
        $this->assertSame([$coupon->id], Coupon::active()->pluck('id')->all());
    }

    public function test_settings_are_cached_and_refreshed_on_write(): void
    {
        $this->assertSame('fallback', Setting::value('shop.name', 'fallback'));

        Setting::put('shop.name', 'Golden Hive');
        $this->assertSame('Golden Hive', Setting::value('shop.name'));

        Setting::put('shop.name', 'Hive & Co');
        $this->assertSame('Hive & Co', Setting::value('shop.name'));

        Setting::put('shop.tax_rate', 18);
        $this->assertSame(18, Setting::value('shop.tax_rate'));
    }
}
