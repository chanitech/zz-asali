<?php

namespace Tests\Feature\Support;

use App\Support\StockPhoto;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StockPhotoTest extends TestCase
{
    /** @return array<string, array{?string, string, string}> */
    public static function photosByProduct(): array
    {
        return [
            'forest honey' => ['raw-honey', 'Tabora Forest Honey', 'dark-jars'],
            'sunflower honey' => ['raw-honey', 'Sunflower Honey', 'sunflower'],
            'other raw honey' => ['raw-honey', 'Something New', 'amber-jars'],
            'honeycomb' => ['honeycomb-and-comb-honey', 'Whole Honeycomb Slab', 'bees-comb'],
            'comb in a jar' => ['honeycomb-and-comb-honey', 'Comb in Honey Jar', 'comb-jar'],
            'ginger honey' => ['infused-and-flavoured-honey', 'Ginger Infused Honey', 'ginger'],
            'pollen' => ['bee-products', 'Bee Pollen Granules', 'pollen'],
            'lip balm' => ['honey-based-products', 'Beeswax Lip Balm', 'wax-pellets'],
            'candle' => ['honey-based-products', 'Beeswax Pillar Candle', 'candles'],
            'ginger tea' => ['honey-based-products', 'Ginger & Lemongrass Honey Tea', 'herbal-tea'],
            'hamper' => ['gift-sets-and-hampers', 'Wellness Hamper', 'honey-scones'],
            'bulk beeswax' => ['wholesale-and-bulk', 'Bulk Beeswax Blocks (5 kg)', 'wax-sheet'],
            'smoker' => ['beekeeping-supplies', 'Stainless Bee Smoker', 'smoker'],
            'category added later' => ['a-category-added-later', 'Anything', 'amber-jars'],
            'no category' => [null, 'Anything', 'amber-jars'],
        ];
    }

    #[DataProvider('photosByProduct')]
    public function test_picks_the_photo_from_the_category_and_the_product_name(?string $category, string $name, string $photo): void
    {
        $this->assertSame($photo, StockPhoto::nameFor($category, $name));
    }

    public function test_every_photo_the_site_can_ask_for_exists(): void
    {
        $sources = [app_path('Support/StockPhoto.php'), ...glob(resource_path('views/{home,pages/*,livewire/shop/*,components/shop/photo-strip}.blade.php'), GLOB_BRACE)];
        $available = array_map(fn (string $path) => basename($path, '.webp'), glob(public_path('img/photos/*.webp')));

        $photos = (new \ReflectionClassConstant(StockPhoto::class, 'PHOTOS'))->getValue();
        $asked = collect($photos)->flatMap(fn (array $set) => [$set['default'], ...array_values($set['words'] ?? [])]);

        foreach ($sources as $source) {
            preg_match_all("/StockPhoto::url\('([a-z-]+)'\)/", file_get_contents($source), $matches);
            $asked = $asked->merge($matches[1]);
        }

        $this->assertSame([], $asked->unique()->diff($available)->values()->all());
    }
}
