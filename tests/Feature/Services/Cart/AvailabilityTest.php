<?php

namespace Tests\Feature\Services\Cart;

use App\Enums\CartIssue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Cart\Availability;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvailabilityTest extends TestCase
{
    use RefreshDatabase;

    private function issue(ProductVariant $variant, int $quantity = 1, ?User $user = null): ?CartIssue
    {
        return (new Availability)->issueFor($variant->load('product.category'), $quantity, $user);
    }

    public function test_a_stocked_variant_can_be_bought(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory())->priced(1000, 5)->create();

        $this->assertNull($this->issue($variant, 5));
    }

    public function test_reports_sold_out_and_low_stock(): void
    {
        $soldOut = ProductVariant::factory()->for(Product::factory())->outOfStock()->create();
        $scarce = ProductVariant::factory()->for(Product::factory())->priced(1000, 3)->create();

        $this->assertSame(CartIssue::SoldOut, $this->issue($soldOut));
        $this->assertSame(CartIssue::LowStock, $this->issue($scarce, 4));
        $this->assertSame('Only 3 left', CartIssue::LowStock->label($scarce));
    }

    public function test_reports_products_and_variants_that_are_switched_off_or_deleted(): void
    {
        $inactiveVariant = ProductVariant::factory()->for(Product::factory())->create(['is_active' => false]);
        $inactiveProduct = ProductVariant::factory()->for(Product::factory()->inactive())->create();
        $inactiveCategory = ProductVariant::factory()->for(Product::factory()->for(Category::factory()->inactive()))->create();
        $deletedVariant = ProductVariant::factory()->for(Product::factory())->create();
        $deletedVariant->delete();
        $deletedProduct = ProductVariant::factory()->for(Product::factory())->create();
        $deletedProduct->product->delete();

        foreach ([$inactiveVariant, $inactiveProduct, $inactiveCategory, $deletedVariant->fresh() ?? $deletedVariant, $deletedProduct] as $variant) {
            $this->assertSame(CartIssue::Unavailable, $this->issue($variant->withTrashed()->find($variant->id)), $variant->id);
        }
    }

    public function test_wholesale_only_products_need_an_approved_wholesale_account(): void
    {
        $variant = ProductVariant::factory()->for(Product::factory()->wholesaleOnly())->create();

        $this->assertSame(CartIssue::WholesaleOnly, $this->issue($variant));
        $this->assertSame(CartIssue::WholesaleOnly, $this->issue($variant, user: User::factory()->create()));
        $this->assertNull($this->issue($variant, user: User::factory()->wholesale()->create()));
    }

    public function test_caps_a_line_at_stock_and_at_the_maximum_line_quantity(): void
    {
        $scarce = ProductVariant::factory()->for(Product::factory())->priced(1000, 3)->create();
        $plenty = ProductVariant::factory()->for(Product::factory())->priced(1000, 500)->create();
        $soldOut = ProductVariant::factory()->for(Product::factory())->outOfStock()->create();

        $availability = new Availability;

        $this->assertSame(3, $availability->maxQuantity($scarce));
        $this->assertSame(99, $availability->maxQuantity($plenty));
        $this->assertSame(0, $availability->maxQuantity($soldOut));
    }
}
