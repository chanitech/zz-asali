<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Real photos (public/img/photos) shown wherever a product or category has no photo of its own.
 * Uploading photos in the admin replaces them automatically.
 */
class StockPhoto
{
    /**
     * Photo per category, then per word in the product's English name. The first word found wins.
     *
     * @var array<string, array{default: string, words?: array<string, string>}>
     */
    private const PHOTOS = [
        'raw-honey' => ['default' => 'amber-jars', 'words' => [
            'forest' => 'dark-jars',
            'acacia' => 'jars-dipper',
            'sunflower' => 'sunflower',
            'citrus' => 'honey-orange',
            'baobab' => 'spoon-pour',
            'highland' => 'single-jar',
            'creamed' => 'dipper-lift',
        ]],
        'honeycomb-and-comb-honey' => ['default' => 'bees-comb', 'words' => [
            'jar' => 'comb-jar',
            'square' => 'comb-jar-top',
        ]],
        'infused-and-flavoured-honey' => ['default' => 'tea-honey', 'words' => [
            'ginger' => 'ginger',
            'cinnamon' => 'cinnamon',
            'lemon' => 'lemon',
            'moringa' => 'moringa',
        ]],
        'bee-products' => ['default' => 'golden-comb', 'words' => [
            'propolis' => 'comb-frame',
            'pollen' => 'pollen',
            'beeswax' => 'wax-sheet',
        ]],
        'honey-based-products' => ['default' => 'soap', 'words' => [
            'candle' => 'candles',
            'balm' => 'wax-pellets',
            'cream' => 'spoon-pour',
            'tea' => 'herbal-tea',
            'drops' => 'honey-drops',
            'vinegar' => 'small-jar',
        ]],
        'gift-sets-and-hampers' => ['default' => 'honey-scones', 'words' => [
            'trio' => 'amber-jars',
        ]],
        'wholesale-and-bulk' => ['default' => 'jar-wall', 'words' => [
            'drum' => 'jar-shades',
            'beeswax' => 'wax-sheet',
        ]],
        'beekeeping-supplies' => ['default' => 'keeper-garden', 'words' => [
            'smoker' => 'smoker',
            'suit' => 'keeper-suit',
            'tool' => 'comb-hand',
        ]],
    ];

    private const FALLBACK = 'amber-jars';

    public static function forProduct(Product $product): string
    {
        return self::url(self::nameFor($product->category?->slug, $product->name));
    }

    public static function forCategory(string $slug): string
    {
        return self::url(self::PHOTOS[$slug]['default'] ?? self::FALLBACK);
    }

    public static function url(string $name): string
    {
        return asset("img/photos/{$name}.webp");
    }

    public static function nameFor(?string $categorySlug, string $productName): string
    {
        $photos = self::PHOTOS[$categorySlug] ?? ['default' => self::FALLBACK];

        foreach ($photos['words'] ?? [] as $word => $photo) {
            if (Str::contains($productName, $word, ignoreCase: true)) {
                return $photo;
            }
        }

        return $photos['default'];
    }
}
