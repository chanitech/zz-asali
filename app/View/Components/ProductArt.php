<?php

namespace App\View\Components;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\View\Component;

/**
 * Inline SVG illustration shown wherever a product or category has no photo yet.
 * Uploading real photos in the admin replaces it automatically.
 */
class ProductArt extends Component
{
    public string $shape;

    /** @var array{honey: string, light: string, dark: string} */
    public array $tone;

    public string $uid;

    /**
     * @param  int  $frame  0 = centred, 1 = close-up, 2 = tilted lifestyle (used as gallery frames)
     */
    public function __construct(
        public ?Product $product = null,
        ?string $shape = null,
        public string $seed = '',
        public int $frame = 0,
    ) {
        $name = Str::lower($product?->name ?? $seed);

        $this->shape = $shape ?? ($product ? static::shapeFor($product->category?->slug, $name) : 'jar');
        $this->tone = static::toneFor($name);
        $this->uid = 'art-'.substr(md5(($product?->id ?? $seed).'-'.$frame), 0, 8);
    }

    /**
     * Picks the drawing that best matches a product, by category and then by keywords in its name.
     */
    public static function shapeFor(?string $categorySlug, string $name): string
    {
        $has = fn (string ...$words): bool => Str::contains($name, $words);

        return match ($categorySlug) {
            'honeycomb-and-comb-honey' => 'comb',
            'bee-products' => match (true) {
                $has('propolis', 'jelly') => 'dropper',
                $has('pollen') => 'granules',
                default => 'block',
            },
            'honey-based-products' => match (true) {
                $has('soap') => 'soap',
                $has('lip') => 'tube',
                $has('cream') => 'tub',
                $has('candle') => 'candle',
                $has('vinegar') => 'bottle',
                $has('tea') => 'tea',
                $has('drops') => 'granules',
                default => 'jar',
            },
            'gift-sets-and-hampers' => 'gift',
            'wholesale-and-bulk' => match (true) {
                $has('drum') => 'drum',
                $has('beeswax') => 'block',
                default => 'bucket',
            },
            'beekeeping-supplies' => 'hive',
            default => 'jar',
        };
    }

    /**
     * The drawing that stands for a whole category on the home page and menus.
     */
    public static function shapeForCategory(string $slug): string
    {
        return match ($slug) {
            'honeycomb-and-comb-honey' => 'comb',
            'bee-products' => 'dropper',
            'honey-based-products' => 'soap',
            'gift-sets-and-hampers' => 'gift',
            'wholesale-and-bulk' => 'bucket',
            'beekeeping-supplies' => 'hive',
            default => 'jar',
        };
    }

    /**
     * Honey colour follows the floral source named in the product, so the range looks varied.
     *
     * @return array{honey: string, light: string, dark: string}
     */
    public static function toneFor(string $name): array
    {
        return match (true) {
            Str::contains($name, ['acacia', 'lemon', 'citrus']) => ['honey' => '#F4CB57', 'light' => '#FBE59A', 'dark' => '#D9A92A'],
            Str::contains($name, ['sunflower']) => ['honey' => '#F2BD1F', 'light' => '#FAD965', 'dark' => '#CF9A0B'],
            Str::contains($name, ['baobab', 'highland', 'kilimanjaro']) => ['honey' => '#CE8A12', 'light' => '#E8B04A', 'dark' => '#A5680A'],
            Str::contains($name, ['forest', 'tabora']) => ['honey' => '#A45F0D', 'light' => '#C9852A', 'dark' => '#7C450A'],
            default => ['honey' => '#E8A317', 'light' => '#F5C95E', 'dark' => '#C7810D'],
        };
    }

    public function render(): View
    {
        return view('components.product-art');
    }
}
