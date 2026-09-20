<?php

namespace Tests\Feature\View\Components;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private function productWithPhoto(): Product
    {
        Storage::fake('public');

        $product = Product::factory()->create(['name' => 'Forest Honey']);
        $product->addMedia(UploadedFile::fake()->image('forest.jpg', 900, 900))->toMediaCollection('images');

        return $product->fresh('media');
    }

    public function test_shows_the_uploaded_photo_in_the_requested_conversion(): void
    {
        $product = $this->productWithPhoto();

        $this->blade('<x-product-image :product="$product" conversion="thumb" />', ['product' => $product])
            ->assertSee('<img', false)
            ->assertSee('forest-thumb.webp', false)
            ->assertSee('alt="Forest Honey"', false)
            ->assertSee('loading="lazy"', false)
            ->assertDontSee('<svg', false);
    }

    public function test_loads_the_photo_eagerly_when_asked(): void
    {
        $product = $this->productWithPhoto();

        $this->blade('<x-product-image :product="$product" :eager="true" />', ['product' => $product])
            ->assertSee('loading="eager"', false);
    }

    public function test_falls_back_to_the_illustration_when_the_product_has_no_photo(): void
    {
        $product = Product::factory()->create()->load('media', 'category');

        $this->blade('<x-product-image :product="$product" />', ['product' => $product])
            ->assertSee('<svg', false)
            ->assertDontSee('<img', false);
    }

    public function test_falls_back_to_the_illustration_for_gallery_slots_beyond_the_uploaded_photos(): void
    {
        $product = $this->productWithPhoto()->load('category');

        $this->blade('<x-product-image :product="$product" :index="1" />', ['product' => $product])
            ->assertSee('<svg', false)
            ->assertDontSee('<img', false);
    }

    public function test_offers_responsive_sizes_for_the_card_conversion(): void
    {
        $product = $this->productWithPhoto();

        $this->blade('<x-product-image :product="$product" sizes="50vw" />', ['product' => $product])
            ->assertSee('forest-card.webp', false)
            ->assertSee('srcset="', false)
            ->assertSee('sizes="50vw"', false)
            ->assertSee('800w', false);
    }

    public function test_omits_srcset_for_conversions_without_responsive_images(): void
    {
        $product = $this->productWithPhoto();

        $this->blade('<x-product-image :product="$product" conversion="large" />', ['product' => $product])
            ->assertSee('forest-large.webp', false)
            ->assertDontSee('srcset', false);
    }

    public function test_escapes_the_product_name_in_the_alt_text(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create(['name' => 'Honey "><script>alert(1)</script>']);
        $product->addMedia(UploadedFile::fake()->image('x.jpg', 600, 600))->toMediaCollection('images');
        $product = $product->fresh('media');

        $this->blade('<x-product-image :product="$product" />', ['product' => $product])
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('alt="Honey &quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"', false);
    }
}
