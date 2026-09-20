<?php

namespace Tests\Feature\Livewire\Shop;

use App\Livewire\Shop\ProductIndex;
use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductIndexTest extends TestCase
{
    use RefreshDatabase;

    /** One active product with a single variant, in a category of its own unless one is given. */
    private function product(string $name, int $price = 10000, int $stock = 10, ?int $grams = 500, array $attributes = []): Product
    {
        return Product::factory()
            ->withVariant($price, $stock, grams: $grams)
            ->create(['name' => $name] + $attributes);
    }

    private function attributeValue(string $attribute, string $value): AttributeValue
    {
        $group = ProductAttribute::firstOrCreate(['name' => $attribute]);

        return AttributeValue::firstOrCreate(['attribute_id' => $group->id, 'value' => $value]);
    }

    public function test_lists_only_products_shoppers_can_see(): void
    {
        $this->product('Visible Honey');
        $this->product('Switched Off Honey', attributes: ['is_active' => false]);
        Product::factory()->for(Category::factory()->inactive())->withVariant()->create(['name' => 'Hidden Category Honey']);
        Product::factory()->wholesaleOnly()->withVariant()->create(['name' => 'Trade Drum']);

        Livewire::test(ProductIndex::class)
            ->assertSee('Visible Honey')
            ->assertDontSee('Switched Off Honey')
            ->assertDontSee('Hidden Category Honey')
            ->assertDontSee('Trade Drum');
    }

    public function test_approved_wholesale_accounts_also_see_wholesale_only_products(): void
    {
        Product::factory()->wholesaleOnly()->withVariant()->create(['name' => 'Trade Drum']);

        Livewire::actingAs(User::factory()->wholesale()->create())
            ->test(ProductIndex::class)
            ->assertSee('Trade Drum');
    }

    public function test_the_category_page_lists_only_that_categorys_products(): void
    {
        $jars = Category::factory()->create(['name' => 'Jar Range']);
        Product::factory()->for($jars)->withVariant()->create(['name' => 'Jar Honey']);
        Product::factory()->withVariant()->create(['name' => 'Candle Product']);

        $this->get(route('categories.show', $jars))
            ->assertOk()
            ->assertSeeText('Jar Range')
            ->assertSeeText('Jar Honey')
            ->assertDontSeeText('Candle Product');
    }

    public function test_the_category_page_returns_404_for_a_switched_off_category(): void
    {
        $category = Category::factory()->inactive()->create();

        $this->get(route('categories.show', $category))->assertNotFound();
    }

    public function test_the_category_page_returns_404_for_an_unknown_category(): void
    {
        $this->get('/category/no-such-category')->assertNotFound();
    }

    public static function attributeFilters(): array
    {
        return [
            'honey type' => ['Honey type', 'type'],
            'floral source' => ['Floral source', 'source'],
        ];
    }

    #[DataProvider('attributeFilters')]
    public function test_filters_by_attribute_value(string $attribute, string $property): void
    {
        $wanted = $this->attributeValue($attribute, 'Acacia');
        $other = $this->attributeValue($attribute, 'Sunflower');
        $this->product('Acacia Jar')->attributeValues()->attach($wanted);
        $this->product('Sunflower Jar')->attributeValues()->attach($other);
        $this->product('Untagged Jar');

        Livewire::test(ProductIndex::class)
            ->set($property, ['acacia'])
            ->assertSee('Acacia Jar')
            ->assertDontSee('Sunflower Jar')
            ->assertDontSee('Untagged Jar');
    }

    public function test_combines_values_of_one_attribute_as_alternatives(): void
    {
        $this->product('Acacia Jar')->attributeValues()->attach($this->attributeValue('Floral source', 'Acacia'));
        $this->product('Sunflower Jar')->attributeValues()->attach($this->attributeValue('Floral source', 'Sunflower'));
        $this->product('Citrus Jar')->attributeValues()->attach($this->attributeValue('Floral source', 'Citrus'));

        Livewire::test(ProductIndex::class)
            ->set('source', ['acacia', 'citrus'])
            ->assertSee('Acacia Jar')
            ->assertSee('Citrus Jar')
            ->assertDontSee('Sunflower Jar');
    }

    public function test_lists_the_available_attribute_values_as_filter_options(): void
    {
        $this->attributeValue('Honey type', 'Creamed');
        $this->attributeValue('Floral source', 'Baobab');

        Livewire::test(ProductIndex::class)
            ->assertSee('Honey type')
            ->assertSee('Creamed')
            ->assertSee('Floral source')
            ->assertSee('Baobab');
    }

    public function test_filters_by_size_bucket(): void
    {
        $this->product('Tiny Jar', grams: 250);
        $this->product('Family Jar', grams: 1000);
        $this->product('Drum', grams: 200000);

        Livewire::test(ProductIndex::class)
            ->set('size', ['small'])
            ->assertSee('Tiny Jar')
            ->assertDontSee('Family Jar')
            ->assertDontSee('Drum')
            ->set('size', ['large', 'bulk'])
            ->assertDontSee('Tiny Jar')
            ->assertSee('Family Jar')
            ->assertSee('Drum');
    }

    public function test_filters_by_price_range_in_shop_currency(): void
    {
        $this->product('Budget Jar', price: 5000);
        $this->product('Mid Jar', price: 15000);
        $this->product('Premium Jar', price: 40000);

        Livewire::test(ProductIndex::class)
            ->set('min', '10000')
            ->set('max', '20000')
            ->assertSee('Mid Jar')
            ->assertDontSee('Budget Jar')
            ->assertDontSee('Premium Jar');
    }

    public function test_price_filter_matches_a_product_when_any_active_variant_is_in_range(): void
    {
        $product = Product::factory()->withVariant(price: 5000, label: '250g')->withVariant(price: 30000, label: '1kg')->create(['name' => 'Two Size Jar']);
        ProductVariant::factory()->for($product)->priced(15000)->create(['is_active' => false]);

        Livewire::test(ProductIndex::class)
            ->set('min', '25000')
            ->assertSee('Two Size Jar')
            ->set('min', '10000')
            ->set('max', '20000')
            ->assertDontSee('Two Size Jar');
    }

    public static function unusablePrices(): array
    {
        return [
            'blank' => [''],
            'text' => ['cheap'],
            'negative' => ['-500'],
        ];
    }

    #[DataProvider('unusablePrices')]
    public function test_ignores_a_price_that_is_blank_or_not_a_positive_number(string $input): void
    {
        $this->product('Any Jar');

        Livewire::test(ProductIndex::class)
            ->set('min', $input)
            ->assertSee('Any Jar');
    }

    public function test_in_stock_only_hides_sold_out_products(): void
    {
        $this->product('Ready Jar', stock: 4);
        $this->product('Sold Out Jar', stock: 0);

        Livewire::test(ProductIndex::class)
            ->assertSee('Sold Out Jar')
            ->set('inStock', true)
            ->assertSee('Ready Jar')
            ->assertDontSee('Sold Out Jar');
    }

    public function test_search_matches_names_regardless_of_case(): void
    {
        $this->product('Acacia Honey');
        $this->product('Baobab Honey');

        Livewire::test(ProductIndex::class)
            ->set('search', 'ACACIA')
            ->assertSee('Acacia Honey')
            ->assertDontSee('Baobab Honey');
    }

    public static function wildcardCharacters(): array
    {
        return ['percent' => ['%'], 'underscore' => ['_'], 'backslash' => ['\\']];
    }

    #[DataProvider('wildcardCharacters')]
    public function test_search_treats_sql_wildcards_literally(string $term): void
    {
        $this->product('Acacia Honey');

        Livewire::test(ProductIndex::class)
            ->set('search', $term)
            ->assertDontSee('Acacia Honey')
            ->assertSee('Nothing matches yet');
    }

    public static function sortOrders(): array
    {
        return [
            'price low to high' => ['price_asc', ['Cheap Jar', 'Mid Jar', 'Dear Jar']],
            'price high to low' => ['price_desc', ['Dear Jar', 'Mid Jar', 'Cheap Jar']],
            'best selling' => ['popular', ['Cheap Jar', 'Dear Jar', 'Mid Jar']],
            'top rated' => ['rating', ['Mid Jar', 'Cheap Jar', 'Dear Jar']],
            'newest' => ['newest', ['Mid Jar', 'Dear Jar', 'Cheap Jar']],
            'featured' => ['featured', ['Dear Jar', 'Cheap Jar', 'Mid Jar']],
            'default' => ['', ['Dear Jar', 'Cheap Jar', 'Mid Jar']],
        ];
    }

    /**
     * @param  array<int, string>  $expected
     */
    #[DataProvider('sortOrders')]
    public function test_sorts_products(string $sort, array $expected): void
    {
        $this->product('Cheap Jar', price: 5000, attributes: ['units_sold' => 90, 'rating_average' => 4.0, 'rating_count' => 3, 'created_at' => now()->subDays(9)]);
        $this->product('Mid Jar', price: 20000, attributes: ['units_sold' => 10, 'rating_average' => 5.0, 'rating_count' => 8, 'created_at' => now()->subDay()]);
        $this->product('Dear Jar', price: 45000, attributes: ['units_sold' => 40, 'rating_average' => 3.0, 'rating_count' => 5, 'created_at' => now()->subDays(4), 'is_featured' => true]);

        Livewire::test(ProductIndex::class)
            ->set('sort', $sort)
            ->assertSeeInOrder($expected);
    }

    public static function hostileSortValues(): array
    {
        return [
            'unknown key' => ['cheapest'],
            'sql fragment' => ['price_asc; DROP TABLE products; --'],
            'column injection' => ['units_sold desc, (select 1)'],
        ];
    }

    #[DataProvider('hostileSortValues')]
    public function test_falls_back_to_the_default_order_for_an_unknown_sort(string $sort): void
    {
        $this->product('First Jar', attributes: ['is_featured' => true]);
        $this->product('Second Jar');

        Livewire::test(ProductIndex::class)
            ->set('sort', $sort)
            ->assertHasNoErrors()
            ->assertSeeInOrder(['First Jar', 'Second Jar']);

        $this->assertSame(2, Product::count());
    }

    public function test_ignores_filter_values_that_are_not_strings(): void
    {
        $this->product('Any Jar');

        Livewire::test(ProductIndex::class)
            ->set('type', ['raw', ['nested']])
            ->set('size', [['nested']])
            ->assertSee('Any Jar');
    }

    public function test_shows_twelve_products_per_page(): void
    {
        Product::factory()->count(13)->withVariant()->create();

        $component = Livewire::test(ProductIndex::class);

        $this->assertCount(12, $component->instance()->products);
        $this->assertSame(13, $component->instance()->products->total());
    }

    public function test_returns_to_the_first_page_when_a_filter_changes(): void
    {
        Product::factory()->count(13)->withVariant()->create();

        Livewire::test(ProductIndex::class)
            ->call('gotoPage', 2)
            ->assertSet('paginators.page', 2)
            ->set('inStock', true)
            ->assertSet('paginators.page', 1);
    }

    public function test_removing_a_chip_drops_only_that_filter(): void
    {
        Livewire::test(ProductIndex::class)
            ->set('type', ['raw', 'creamed'])
            ->set('inStock', true)
            ->call('removeFilter', 'type', 'raw')
            ->assertSet('type', ['creamed'])
            ->assertSet('inStock', true)
            ->call('removeFilter', 'stock')
            ->assertSet('inStock', false);
    }

    public function test_removing_the_price_chip_clears_both_bounds(): void
    {
        Livewire::test(ProductIndex::class)
            ->set('min', '5000')
            ->set('max', '9000')
            ->call('removeFilter', 'price')
            ->assertSet('min', '')
            ->assertSet('max', '');
    }

    public function test_rejects_removing_a_property_that_is_not_a_filter(): void
    {
        Livewire::test(ProductIndex::class)
            ->set('search', 'acacia')
            ->call('removeFilter', 'search')
            ->call('removeFilter', 'categorySlug')
            ->assertSet('search', 'acacia');
    }

    public function test_clearing_filters_resets_search_and_sort_too(): void
    {
        Livewire::test(ProductIndex::class)
            ->set('search', 'acacia')
            ->set('sort', 'price_asc')
            ->set('size', ['small'])
            ->call('clearFilters')
            ->assertSet('search', '')
            ->assertSet('sort', '')
            ->assertSet('size', []);
    }

    public function test_reads_filters_from_the_query_string(): void
    {
        Livewire::withQueryParams(['q' => 'acacia', 'stock' => '1', 'sort' => 'price_desc', 'min' => '5000'])
            ->test(ProductIndex::class)
            ->assertSet('search', 'acacia')
            ->assertSet('inStock', true)
            ->assertSet('sort', 'price_desc')
            ->assertSet('min', '5000');
    }

    public function test_shows_an_empty_state_when_nothing_matches(): void
    {
        $this->product('Acacia Honey');

        Livewire::test(ProductIndex::class)
            ->set('search', 'zzzz')
            ->assertSee('Nothing matches yet')
            ->assertSee('Results for');
    }

    public function test_escapes_the_search_term_in_the_heading(): void
    {
        Livewire::test(ProductIndex::class)
            ->set('search', '<script>alert("q")</script>')
            ->assertDontSeeHtml('<script>alert("q")</script>')
            ->assertSeeHtml('&lt;script&gt;alert(');
    }

    public function test_runs_the_same_number_of_queries_however_many_products_are_listed(): void
    {
        Product::factory()->count(2)->withVariant()->withVariant(label: '1kg')->create();
        Livewire::test(ProductIndex::class); // warms the settings cache, which is read once per request
        DB::enableQueryLog();
        Livewire::test(ProductIndex::class);
        $queriesForTwo = count(DB::getQueryLog());

        Product::factory()->count(10)->withVariant()->withVariant(label: '1kg')->create();
        DB::flushQueryLog();
        Livewire::test(ProductIndex::class);

        $this->assertSame($queriesForTwo, count(DB::getQueryLog()));
    }
}
