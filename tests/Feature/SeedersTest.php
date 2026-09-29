<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\SwahiliContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_database_seeds_completely(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Category::count());
        $this->assertGreaterThanOrEqual(25, Product::count());
        $this->assertGreaterThan(Product::count(), ProductVariant::count());
        $this->assertGreaterThan(0, Order::count());

        // Every product, including inactive-category ones, sits in one of the eight categories.
        $this->assertSame(0, Product::whereDoesntHave('category')->count());
        $this->assertSame(0, Product::doesntHave('variants')->count());
    }

    public function test_seeded_orders_add_up_and_have_real_numbers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Order::where('number', 'like', 'TMP-%')->count());

        Order::with('items')->get()->each(function (Order $order) {
            $this->assertSame($order->items->sum('line_total'), $order->subtotal, $order->number);
            $this->assertSame($order->subtotal - $order->discount_total + $order->shipping_total + $order->tax_total, $order->total, $order->number);
        });
    }

    public function test_the_seeded_accounts_have_the_right_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertTrue(User::where('email', 'admin@goldenhive.test')->first()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'staff@goldenhive.test')->first()->hasRole('staff'));
        $this->assertTrue(User::where('email', 'wholesale@example.test')->first()->isWholesale());
        $this->assertFalse(User::where('email', 'pending-wholesale@example.test')->first()->isWholesale());
    }

    public function test_beekeeping_supplies_are_switched_off_by_default(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertFalse(Category::where('slug', 'beekeeping-supplies')->first()->is_active);
        $this->assertSame(0, Product::active()->whereHas('category', fn ($q) => $q->where('slug', 'beekeeping-supplies'))->count());
    }

    public function test_reseeding_does_not_duplicate_the_catalogue(): void
    {
        $this->seed(DatabaseSeeder::class);
        $products = Product::count();
        $variants = ProductVariant::count();
        $tiers = DB::table('wholesale_prices')->count();

        $this->seed(ProductSeeder::class);

        $this->assertSame($products, Product::count());
        $this->assertSame($variants, ProductVariant::count());
        $this->assertSame($tiers, DB::table('wholesale_prices')->count());
    }

    public function test_wholesale_only_products_exist_and_have_price_tiers(): void
    {
        $this->seed(DatabaseSeeder::class);

        $drum = Product::where('slug', 'wildflower-raw-honey-200-l-drum')->firstOrFail();

        $this->assertTrue($drum->is_wholesale_only);
        $this->assertGreaterThan(0, $drum->variants->first()->wholesalePrices()->count());
    }

    public function test_the_seeded_catalogue_reads_in_kiswahili(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, Product::withTrashed()->whereNull('translations->sw->name')->count());
        $this->assertSame(0, Category::whereNull('translations->sw->name')->count());
        $this->assertSame('Asali ya Mikakaya', Product::where('slug', 'acacia-honey')->first()->tr('name', 'sw'));
        $this->assertSame('Kikapu', ProductVariant::where('label', 'Hamper')->first()->tr('label', 'sw'));
    }

    public function test_reseeding_kiswahili_keeps_what_an_admin_wrote(): void
    {
        $this->seed(DatabaseSeeder::class);
        $acacia = Product::where('slug', 'acacia-honey')->first();
        $acacia->setTranslations('sw', [...$acacia->translations['sw'], 'name' => 'Asali ya Acacia'])->save();

        $this->seed(SwahiliContentSeeder::class);

        $this->assertSame('Asali ya Acacia', $acacia->fresh()->tr('name', 'sw'));
    }

    public function test_wildflower_honey_is_sold_in_the_poster_sizes_and_prices(): void
    {
        $this->seed(DatabaseSeeder::class);

        $sizes = Product::where('slug', 'wildflower-raw-honey')->firstOrFail()
            ->variants()->orderBy('sort_order')->get()
            ->map(fn (ProductVariant $variant) => [$variant->label, $variant->price])->all();

        $this->assertSame([['300g', 3500], ['500g', 5000], ['900g', 10000], ['1kg', 12000]], $sizes);
    }

    public function test_reseeding_retires_sizes_dropped_from_the_catalogue(): void
    {
        $this->seed(DatabaseSeeder::class);
        $dropped = ProductVariant::factory()
            ->for(Product::where('slug', 'wildflower-raw-honey')->firstOrFail())
            ->create(['sku' => 'GH-RAW-002-5L', 'label' => '5 L']);

        $this->seed(ProductSeeder::class);

        $this->assertSoftDeleted($dropped);
    }
}
