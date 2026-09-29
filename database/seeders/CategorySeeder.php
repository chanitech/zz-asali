<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Raw Honey', 'Unfiltered, unheated honey from single floral sources: wildflower, acacia, forest, sunflower, citrus and more.'],
            ['Honeycomb & Comb Honey', 'Honey the way the bees made it, still sealed in the comb.'],
            ['Infused & Flavoured Honey', 'Raw honey infused with ginger, cinnamon, lemon, garlic and moringa.'],
            ['Bee Products', 'Propolis, royal jelly, bee pollen and pure beeswax from our hives.'],
            ['Honey-Based Products', 'Soap, lip balm, skin cream, candles, honey vinegar, tea and sweets made with our honey and beeswax.'],
            ['Gift Sets & Hampers', 'Ready-to-give honey sets, beautifully packed.'],
            ['Wholesale & Bulk', 'Buckets and drums for shops, restaurants, hotels and manufacturers.'],
            ['Beekeeping Supplies', 'Hives, smokers, protective gear and tools for beekeepers.'],
        ];

        foreach ($categories as $i => [$name, $description]) {
            Category::updateOrCreate(
                ['slug' => str($name)->replace('&', 'and')->slug()->toString()],
                [
                    'name' => $name,
                    'description' => $description,
                    'sort_order' => $i,
                    // A live shop opens with Raw Honey only; locally, beekeeping supplies stay off until enabled.
                    'is_active' => app()->isProduction() ? $name === 'Raw Honey' : $name !== 'Beekeeping Supplies',
                ],
            );
        }

        $rawHoney = Category::where('slug', 'raw-honey')->first();

        if (app()->isProduction() && $rawHoney->getMedia('image')->isEmpty()) {
            $rawHoney->addMedia(database_path('seeders/images/zz-lineup.jpg'))->preservingOriginal()->toMediaCollection('image');
        }
    }
}
