<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_product_with_its_category_breadcrumb_and_price(): void
    {
        $category = Category::factory()->create(['name' => 'Raw Jars']);
        $product = Product::factory()->for($category)->withVariant(price: 9500, label: '250g')->create([
            'name' => 'Tabora Forest Honey',
            'short_description' => 'Dark and malty.',
        ]);

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeText('Tabora Forest Honey')
            ->assertSeeText('Dark and malty.')
            ->assertSeeText('Raw Jars')
            ->assertSeeText('TSh 9,500');
    }

    public function test_marks_the_stock_photo_of_a_product_without_its_own_photos_as_a_sample(): void
    {
        $product = Product::factory()->withVariant()->create(['name' => 'Whole Honeycomb Slab']);

        $this->get(route('products.show', $product))
            ->assertSee('img/photos/', false)
            ->assertSeeText('Sample picture');
    }

    public function test_does_not_call_an_uploaded_photo_a_sample(): void
    {
        Storage::fake('public');
        $product = Product::factory()->withVariant()->create();
        $product->addMedia(UploadedFile::fake()->image('real.jpg', 900, 900))->toMediaCollection('images');

        $this->get(route('products.show', $product))
            ->assertSee('real-large.webp', false)
            ->assertDontSeeText('Sample picture');
    }

    public function test_returns_404_for_an_unknown_product(): void
    {
        $this->get('/products/no-such-honey')->assertNotFound();
    }

    public function test_returns_404_for_a_product_that_is_switched_off(): void
    {
        $product = Product::factory()->inactive()->withVariant()->create();

        $this->get(route('products.show', $product))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('products.show', $product))->assertNotFound();
    }

    public function test_returns_404_when_the_products_category_is_switched_off(): void
    {
        $product = Product::factory()->for(Category::factory()->inactive())->withVariant()->create();

        $this->get(route('products.show', $product))->assertNotFound();
    }

    public function test_lets_staff_preview_a_switched_off_product(): void
    {
        $this->seed(RoleSeeder::class);
        $product = Product::factory()->inactive()->withVariant()->create(['name' => 'Draft Honey']);

        $this->actingAs(User::factory()->staff()->create())
            ->get(route('products.show', $product))
            ->assertOk()
            ->assertSeeText('Draft Honey')
            ->assertSeeText('Preview: this product is switched off');
    }

    public function test_shows_approved_reviews_only_and_abbreviates_reviewer_names(): void
    {
        $product = Product::factory()->withVariant()->create();
        $reviewer = User::factory()->create(['name' => 'Amina Juma']);
        Review::factory()->for($product)->for($reviewer)->create(['title' => 'Tastes wonderful', 'rating' => 5]);
        Review::factory()->for($product)->pending()->create(['title' => 'Awaiting moderation']);

        $this->get(route('products.show', $product))
            ->assertSeeText('Tastes wonderful')
            ->assertSeeText('Amina J.')
            ->assertSeeText('Verified purchase')
            ->assertDontSeeText('Amina Juma')
            ->assertDontSeeText('Awaiting moderation');
    }

    public function test_shows_related_products_from_the_same_category_that_shoppers_can_see(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->for($category)->withVariant()->create(['name' => 'Main Honey']);
        Product::factory()->for($category)->withVariant()->create(['name' => 'Sibling Alpha']);
        Product::factory()->for($category)->inactive()->withVariant()->create(['name' => 'Sibling Hidden']);
        Product::factory()->withVariant()->create(['name' => 'Stranger Honey']);

        $this->get(route('products.show', $product))
            ->assertSeeText('Sibling Alpha')
            ->assertDontSeeText('Sibling Hidden')
            ->assertDontSeeText('Stranger Honey');
    }

    public function test_builds_the_whatsapp_link_from_the_contact_setting(): void
    {
        Setting::put('contact.whatsapp', '+255 712 345 678', 'contact');
        $product = Product::factory()->withVariant()->create(['name' => 'Forest Honey']);

        $this->get(route('products.show', $product))
            ->assertSee('https://wa.me/255712345678?text=Hello%21%20I%27d%20like%20to%20ask%20about%20Forest%20Honey.', false);
    }

    public function test_escapes_html_in_the_product_name_and_reviews(): void
    {
        $product = Product::factory()->withVariant()->create(['name' => 'Honey <script>alert("name")</script>']);
        Review::factory()->for($product)->create(['body' => '<img src=x onerror=alert("review")>']);

        $this->get(route('products.show', $product))
            ->assertSee('&lt;script&gt;alert(', false)
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<img src=x onerror', false);
    }

    public function test_strips_raw_html_and_unsafe_links_from_the_markdown_description(): void
    {
        $product = Product::factory()->withVariant()->create([
            'description' => "Pure **raw** honey.\n\n<script>alert('desc')</script>\n\n[Click me](javascript:alert('link'))",
        ]);

        $this->get(route('products.show', $product))
            ->assertSee('<strong>raw</strong>', false)
            ->assertDontSee("<script>alert('desc')</script>", false)
            ->assertDontSee('javascript:alert', false);
    }
}
