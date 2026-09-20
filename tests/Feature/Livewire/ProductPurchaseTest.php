<?php

namespace Tests\Feature\Livewire;

use App\Enums\WholesaleStatus;
use App\Livewire\ProductPurchase;
use App\Models\Cart;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\WholesalePrice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductPurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_starts_on_the_first_variant_that_is_in_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->outOfStock()->create(['sort_order' => 1]);
        $available = ProductVariant::factory()->for($product)->create(['sort_order' => 2, 'stock' => 5]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSet('variantId', $available->id);
    }

    public function test_starts_on_the_first_variant_when_everything_is_sold_out(): void
    {
        $product = Product::factory()->create();
        $first = ProductVariant::factory()->for($product)->outOfStock()->create(['sort_order' => 1]);
        ProductVariant::factory()->for($product)->outOfStock()->create(['sort_order' => 2]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSet('variantId', $first->id);
    }

    public function test_choosing_a_size_shows_that_sizes_price(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->priced(9500)->create(['label' => '250g', 'sort_order' => 1]);
        $large = ProductVariant::factory()->for($product)->priced(30000)->create(['label' => '1kg', 'sort_order' => 2]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSee('TSh 9,500')
            ->call('selectVariant', $large->id)
            ->assertSet('variantId', $large->id)
            ->assertSee('TSh 30,000');
    }

    public function test_ignores_a_variant_that_belongs_to_another_product_or_is_switched_off(): void
    {
        $product = Product::factory()->withVariant()->create();
        $current = $product->variants()->first();
        $foreign = ProductVariant::factory()->create();
        $hidden = ProductVariant::factory()->for($product)->create(['is_active' => false]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->call('selectVariant', $foreign->id)
            ->call('selectVariant', $hidden->id)
            ->assertSet('variantId', $current->id);
    }

    public function test_does_not_offer_variants_that_are_switched_off(): void
    {
        $product = Product::factory()->withVariant(label: '500g')->create();
        ProductVariant::factory()->for($product)->create(['label' => 'Secret Size', 'is_active' => false]);
        ProductVariant::factory()->for($product)->create(['label' => 'Second Size']);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSee('Second Size')
            ->assertDontSee('Secret Size');
    }

    public function test_says_the_product_is_unavailable_when_it_has_no_active_variants(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['is_active' => false]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSee('This product is not available right now.');
    }

    public function test_quantity_stays_between_one_and_the_stock_on_hand(): void
    {
        $product = Product::factory()->withVariant(stock: 3)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->call('decrement')
            ->assertSet('quantity', 1)
            ->call('increment')->call('increment')->call('increment')->call('increment')
            ->assertSet('quantity', 3);
    }

    public static function typedQuantities(): array
    {
        return [
            'above the stock' => [500, 3],
            'zero' => [0, 1],
            'negative' => [-4, 1],
            'within stock' => [2, 2],
        ];
    }

    #[DataProvider('typedQuantities')]
    public function test_clamps_a_typed_quantity(int $typed, int $expected): void
    {
        $product = Product::factory()->withVariant(stock: 3)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', $typed)
            ->assertSet('quantity', $expected);
    }

    public function test_never_allows_more_than_ninety_nine_of_one_item(): void
    {
        $product = Product::factory()->withVariant(stock: 500)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 250)
            ->assertSet('quantity', 99);
    }

    public function test_lowers_the_quantity_when_switching_to_a_size_with_less_stock(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['stock' => 10, 'sort_order' => 1]);
        $scarce = ProductVariant::factory()->for($product)->create(['stock' => 2, 'sort_order' => 2]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 6)
            ->call('selectVariant', $scarce->id)
            ->assertSet('quantity', 2);
    }

    public static function stockMessages(): array
    {
        return [
            'plenty' => [50, 'In stock'],
            'running low' => [3, 'Only 3 left in stock'],
            'none' => [0, 'Sold out'],
        ];
    }

    #[DataProvider('stockMessages')]
    public function test_tells_the_shopper_how_much_stock_is_left(int $stock, string $message): void
    {
        $product = Product::factory()->withVariant(stock: $stock)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])->assertSee($message);
    }

    public function test_shows_a_sale_price_next_to_the_regular_price(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['price' => 8000, 'compare_at_price' => 10000]);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSee('TSh 8,000')
            ->assertSee('TSh 10,000');
    }

    private function productWithTier(): Product
    {
        $product = Product::factory()->withVariant(price: 10000, stock: 200)->create();
        WholesalePrice::create(['product_variant_id' => $product->variants()->first()->id, 'min_quantity' => 12, 'price' => 9000]);

        return $product;
    }

    public function test_approved_wholesale_accounts_get_the_tier_price_from_the_minimum_quantity(): void
    {
        $product = $this->productWithTier();

        Livewire::actingAs(User::factory()->wholesale()->create())
            ->test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 11)
            ->assertSee('TSh 10,000')
            ->assertDontSee('Trade price')
            ->set('quantity', 12)
            ->assertSee('Trade price')
            ->assertSee('TSh 9,000')
            ->assertSee('12+ units');
    }

    public function test_retail_shoppers_always_pay_the_shelf_price_and_do_not_see_the_tiers(): void
    {
        $product = $this->productWithTier();

        Livewire::actingAs(User::factory()->create())
            ->test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 50)
            ->assertSee('TSh 10,000')
            ->assertDontSee('TSh 9,000')
            ->assertDontSee('Wholesale pricing');
    }

    public function test_a_wholesale_tier_can_never_raise_the_price_above_the_shelf_price(): void
    {
        $product = Product::factory()->withVariant(price: 10000, stock: 200)->create();
        WholesalePrice::create(['product_variant_id' => $product->variants()->first()->id, 'min_quantity' => 5, 'price' => 12000]);

        Livewire::actingAs(User::factory()->wholesale()->create())
            ->test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 5)
            ->assertSee('TSh 10,000')
            ->assertDontSee('TSh 12,000')
            ->assertDontSee('Wholesale pricing');
    }

    public function test_wholesale_only_products_show_an_application_prompt_to_guests(): void
    {
        $product = Product::factory()->wholesaleOnly()->withVariant(price: 1900000)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSee('Wholesale accounts only')
            ->assertDontSee('TSh 1,900,000')
            ->assertDontSee('Add to cart');
    }

    public function test_wholesale_only_products_stay_locked_while_an_application_is_pending(): void
    {
        $product = Product::factory()->wholesaleOnly()->withVariant()->create();
        $applicant = User::factory()->wholesale(WholesaleStatus::Pending)->create();

        Livewire::actingAs($applicant)
            ->test(ProductPurchase::class, ['product' => $product])
            ->assertSee('Wholesale accounts only');
    }

    public function test_wholesale_only_products_are_priced_and_buyable_for_approved_accounts(): void
    {
        $product = Product::factory()->wholesaleOnly()->withVariant(price: 1900000)->create();

        Livewire::actingAs(User::factory()->wholesale()->create())
            ->test(ProductPurchase::class, ['product' => $product])
            ->assertDontSee('Wholesale accounts only')
            ->assertSee('TSh 1,900,000')
            ->assertSee('Add to cart');
    }

    public function test_the_product_cannot_be_swapped_from_the_browser(): void
    {
        $product = Product::factory()->withVariant()->create();
        $other = Product::factory()->wholesaleOnly()->withVariant(price: 777000)->create();

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::test(ProductPurchase::class, ['product' => $product])->set('productId', $other->id);
    }

    public function test_adding_to_the_cart_starts_a_guest_cart_and_opens_the_drawer(): void
    {
        $product = Product::factory()->withVariant(price: 9500, stock: 10)->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 3)
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertDispatched('cart-updated')
            ->assertDispatched('open-cart');

        $cart = Cart::sole();
        $this->assertNull($cart->user_id);
        $this->assertSame($product->variants()->first()->id, $cart->items()->sole()->product_variant_id);
        $this->assertSame(3, $cart->items()->sole()->quantity);
    }

    public function test_adds_the_size_that_is_selected(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->create(['sort_order' => 1]);
        $large = ProductVariant::factory()->for($product)->create(['sort_order' => 2]);

        Livewire::actingAs($user)->test(ProductPurchase::class, ['product' => $product])
            ->call('selectVariant', $large->id)
            ->call('addToCart');

        $this->assertSame($large->id, Cart::where('user_id', $user->id)->first()->items()->sole()->product_variant_id);
    }

    public function test_shows_the_reason_and_stays_closed_when_the_cart_refuses_the_item(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant(stock: 3)->create();

        Livewire::actingAs($user)->test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 3)
            ->call('addToCart')
            ->call('addToCart')
            ->assertHasErrors(['cart'])
            ->assertSee('You already have 3 in your cart, and only 3 are in stock.')
            ->assertNotDispatched('open-cart');

        $this->assertSame(3, Cart::where('user_id', $user->id)->first()->items()->sole()->quantity);
    }

    public function test_refuses_a_sold_out_size_even_if_the_button_is_forced(): void
    {
        $product = Product::factory()->create(['name' => 'Acacia Honey']);
        ProductVariant::factory()->for($product)->outOfStock()->create(['label' => '500g']);

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->call('addToCart')
            ->assertSee('Sorry, Acacia Honey (500g) is sold out.');

        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_wholesale_only_products_cannot_be_added_by_a_guest(): void
    {
        $product = Product::factory()->wholesaleOnly()->withVariant()->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->call('addToCart')
            ->assertNotDispatched('cart-updated');

        $this->assertDatabaseCount('carts', 0);
    }

    public function test_approved_wholesale_accounts_can_add_wholesale_only_products(): void
    {
        $user = User::factory()->wholesale()->create();
        $product = Product::factory()->wholesaleOnly()->withVariant(stock: 100)->create();

        Livewire::actingAs($user)->test(ProductPurchase::class, ['product' => $product])
            ->set('quantity', 5)
            ->call('addToCart')
            ->assertDispatched('open-cart');

        $this->assertSame(5, Cart::where('user_id', $user->id)->first()->items()->sole()->quantity);
    }

    public function test_the_add_button_is_disabled_for_a_sold_out_size(): void
    {
        $product = Product::factory()->create();
        ProductVariant::factory()->for($product)->outOfStock()->create();

        Livewire::test(ProductPurchase::class, ['product' => $product])
            ->assertSeeHtml('wire:click="addToCart"')
            ->assertSeeHtml('disabled="disabled"');
    }
}
