<?php

namespace Tests\Feature\View\Components;

use App\Models\Category;
use App\Models\Product;
use App\View\Components\ProductArt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductArtTest extends TestCase
{
    use RefreshDatabase;

    public static function drawings(): array
    {
        return array_combine(
            $shapes = ['jar', 'granules', 'comb', 'dropper', 'block', 'soap', 'tube', 'tub', 'candle', 'bottle', 'tea', 'gift', 'bucket', 'drum', 'hive'],
            array_map(fn (string $shape) => [$shape], $shapes),
        );
    }

    #[DataProvider('drawings')]
    public function test_every_drawing_renders_in_all_three_gallery_frames(string $shape): void
    {
        foreach ([0, 1, 2] as $frame) {
            $this->blade('<x-product-art :shape="$shape" seed="sample" :frame="$frame" />', ['shape' => $shape, 'frame' => $frame])
                ->assertSee('<svg', false)
                ->assertSee('viewBox="0 0 400 400"', false)
                ->assertSee('aria-hidden="true"', false);
        }
    }

    public function test_the_same_product_always_draws_the_same_picture(): void
    {
        $product = Product::factory()->for(Category::factory()->create(['slug' => 'bee-products']))->create(['name' => 'Bee Pollen Granules']);
        $product->load('category');

        $first = (string) $this->blade('<x-product-art :product="$product" />', ['product' => $product]);
        $second = (string) $this->blade('<x-product-art :product="$product" />', ['product' => $product]);

        $this->assertSame($first, $second);
    }

    public function test_different_frames_use_different_element_ids_so_several_can_share_a_page(): void
    {
        $frameZero = (string) $this->blade('<x-product-art shape="jar" seed="a" :frame="0" />');
        $frameOne = (string) $this->blade('<x-product-art shape="jar" seed="a" :frame="1" />');

        preg_match('/id="(art-[a-f0-9]+)-bg"/', $frameZero, $zero);
        preg_match('/id="(art-[a-f0-9]+)-bg"/', $frameOne, $one);

        $this->assertNotSame($zero[1], $one[1]);
    }

    public static function shapesByProduct(): array
    {
        return [
            'raw honey jar' => ['raw-honey', 'tabora forest honey', 'jar'],
            'comb' => ['honeycomb-and-comb-honey', 'whole honeycomb slab', 'comb'],
            'propolis' => ['bee-products', 'propolis tincture', 'dropper'],
            'royal jelly' => ['bee-products', 'fresh royal jelly', 'dropper'],
            'pollen' => ['bee-products', 'bee pollen granules', 'granules'],
            'beeswax' => ['bee-products', 'pure beeswax block', 'block'],
            'soap' => ['honey-based-products', 'honey & oat soap', 'soap'],
            'lip balm' => ['honey-based-products', 'beeswax lip balm', 'tube'],
            'cream' => ['honey-based-products', 'honey & shea skin cream', 'tub'],
            'candle' => ['honey-based-products', 'beeswax pillar candle', 'candle'],
            'vinegar' => ['honey-based-products', 'raw honey vinegar', 'bottle'],
            'tea' => ['honey-based-products', 'ginger & lemongrass honey tea', 'tea'],
            'honey drops' => ['honey-based-products', 'honey drops', 'granules'],
            'other honey product' => ['honey-based-products', 'something new', 'jar'],
            'hamper' => ['gift-sets-and-hampers', 'wellness hamper', 'gift'],
            'drum' => ['wholesale-and-bulk', 'wildflower raw honey 200 l drum', 'drum'],
            'bulk beeswax' => ['wholesale-and-bulk', 'bulk beeswax blocks (5 kg)', 'block'],
            'bucket' => ['wholesale-and-bulk', 'wildflower raw honey 20 l bucket', 'bucket'],
            'beekeeping gear' => ['beekeeping-supplies', 'hive tool', 'hive'],
            'no category' => [null, 'anything', 'jar'],
        ];
    }

    #[DataProvider('shapesByProduct')]
    public function test_picks_the_drawing_from_the_category_and_the_product_name(?string $category, string $name, string $shape): void
    {
        $this->assertSame($shape, ProductArt::shapeFor($category, $name));
    }

    public static function toneNames(): array
    {
        return [
            'acacia is pale' => ['acacia honey', '#F4CB57'],
            'sunflower is bright' => ['sunflower honey', '#F2BD1F'],
            'highland is deep' => ['kilimanjaro highland honey', '#CE8A12'],
            'forest is dark' => ['tabora forest honey', '#A45F0D'],
            'anything else is amber' => ['wildflower raw honey', '#E8A317'],
        ];
    }

    #[DataProvider('toneNames')]
    public function test_honey_colour_follows_the_floral_source_in_the_name(string $name, string $honey): void
    {
        $this->assertSame($honey, ProductArt::toneFor($name)['honey']);
    }

    public function test_each_category_has_a_representative_drawing(): void
    {
        $this->assertSame('jar', ProductArt::shapeForCategory('raw-honey'));
        $this->assertSame('comb', ProductArt::shapeForCategory('honeycomb-and-comb-honey'));
        $this->assertSame('dropper', ProductArt::shapeForCategory('bee-products'));
        $this->assertSame('gift', ProductArt::shapeForCategory('gift-sets-and-hampers'));
        $this->assertSame('bucket', ProductArt::shapeForCategory('wholesale-and-bulk'));
        $this->assertSame('hive', ProductArt::shapeForCategory('beekeeping-supplies'));
        $this->assertSame('jar', ProductArt::shapeForCategory('a-category-added-later'));
    }
}
