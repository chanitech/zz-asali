<?php

namespace Database\Seeders;

use App\Models\AttributeValue;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /** SKU prefix per category slug. */
    private const CODES = [
        'raw-honey' => 'RAW',
        'honeycomb-and-comb-honey' => 'HCB',
        'infused-and-flavoured-honey' => 'INF',
        'bee-products' => 'BEE',
        'honey-based-products' => 'HBP',
        'gift-sets-and-hampers' => 'GFT',
        'wholesale-and-bulk' => 'WHL',
        'beekeeping-supplies' => 'BKS',
    ];

    /** Sizes dropped from the catalogue. Re-seeding retires them; the soft delete keeps past orders intact. */
    private const RETIRED_SKUS = ['GH-RAW-002-250G', 'GH-RAW-002-5L'];

    private const HONEY_NUTRITION = 'Typical values per 100 g: energy about 304 kcal, carbohydrate about 82 g (of which sugars about 80 g), fat 0 g, protein under 1 g. A natural product: values vary with each harvest.';

    private const HONEY_USAGE = 'Store in a cool, dry place with the lid closed; do not refrigerate. Natural crystallisation is normal and does not mean the honey has spoiled: stand the jar in warm water (below 40 °C) to make it runny again. Not suitable for infants under 12 months.';

    public function run(): void
    {
        $categories = Category::query()->pluck('id', 'slug');
        $values = AttributeValue::query()->with('attribute')->get()
            ->mapWithKeys(fn ($v) => [$v->attribute->slug.':'.$v->slug => $v->id]);

        $catalogue = $this->catalogue();

        // A live shop starts with the real Z&Z range only; everything else is demo stock.
        if (app()->isProduction()) {
            $catalogue = array_filter(array_map(fn (array $products) => array_filter($products, fn (array $data) => $data['live'] ?? false), $catalogue));
        }

        foreach ($catalogue as $categorySlug => $products) {
            foreach ($products as $n => $data) {
                $product = Product::firstOrNew(['slug' => Str::slug($data['name'])]);

                $product->fill([
                    'category_id' => $categories[$categorySlug],
                    'name' => $data['name'],
                    'short_description' => $data['short'],
                    'description' => $data['description'],
                    'origin' => $data['origin'] ?? null,
                    'tasting_notes' => $data['tasting'] ?? null,
                    'nutrition' => $data['nutrition'] ?? null,
                    'usage_instructions' => $data['usage'] ?? null,
                    'badges' => $data['badges'] ?? [],
                    'is_active' => true,
                    'is_featured' => $data['featured'] ?? false,
                    'is_wholesale_only' => $data['wholesale_only'] ?? false,
                    'units_sold' => $product->exists ? $product->units_sold : (($data['featured'] ?? false) ? random_int(150, 420) : random_int(10, 160)),
                ])->save();

                $ids = array_filter([
                    isset($data['type']) ? $values['honey-type:'.Str::slug($data['type'])] : null,
                    isset($data['source']) ? $values['floral-source:'.Str::slug($data['source'])] : null,
                ]);
                $product->attributeValues()->sync($ids);

                foreach ($data['sizes'] as $order => [$label, $grams, $price]) {
                    $variant = ProductVariant::updateOrCreate(
                        ['sku' => sprintf('GH-%s-%03d-%s', self::CODES[$categorySlug], $n + 1, strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $label)))],
                        [
                            'product_id' => $product->id,
                            'label' => $label,
                            'weight_grams' => $grams,
                            'price' => $price,
                            'compare_at_price' => ($data['sale'] ?? false) && $order === 0 ? (int) (round($price * 1.15 / 500) * 500) : null,
                            'stock' => $data['stock'][$label] ?? random_int(15, 120),
                            'low_stock_threshold' => 5,
                            'sort_order' => $order,
                            'is_active' => true,
                        ],
                    );

                    $this->syncWholesaleTiers($variant, $data, $categorySlug);
                }

                if (app()->isProduction() && isset($data['photos']) && $product->getMedia('images')->isEmpty()) {
                    foreach ($data['photos'] as $photo) {
                        $product->addMedia(database_path("seeders/images/{$photo}.jpg"))->preservingOriginal()->toMediaCollection('images');
                    }
                }
            }
        }

        ProductVariant::query()->whereIn('sku', self::RETIRED_SKUS)->get()->each->delete();
    }

    /** Bulk tiers: explicit ones from the catalogue, or 12+/48+ discounts on 500 g and 1 kg honey. */
    private function syncWholesaleTiers(ProductVariant $variant, array $data, string $categorySlug): void
    {
        $tiers = $data['tiers'][$variant->label] ?? null;

        if ($tiers === null && in_array($categorySlug, ['raw-honey', 'infused-and-flavoured-honey'], true)
            && in_array($variant->weight_grams, [500, 1000], true)) {
            $tiers = [12 => $this->round500($variant->price * 0.88, floor: true), 48 => $this->round500($variant->price * 0.80, floor: true)];
        }

        $variant->wholesalePrices()->delete();

        foreach ($tiers ?? [] as $min => $price) {
            $variant->wholesalePrices()->create(['min_quantity' => $min, 'price' => $price]);
        }
    }

    private function catalogue(): array
    {
        $honey = fn (int $perKg, bool $bulk = true) => array_values(array_filter([
            ['250g', 250, $this->round500($perKg * 0.32)],
            ['500g', 500, $this->round500($perKg * 0.55)],
            ['1kg', 1000, $perKg],
            $bulk ? ['5 L', 7000, $this->round500($perKg * 4.3)] : null,
        ]));

        $rawBadges = ['Raw & unfiltered', 'Traceable source', 'No additives', 'Lab tested'];

        return [
            'raw-honey' => [
                [
                    'name' => 'Tabora Forest Honey',
                    'short' => 'Dark, rich miombo woodland honey with a deep, malty flavour.',
                    'description' => "Our best-loved honey. Bees forage on the flowering miombo woodland around Tabora, and the result is a dark amber honey with a full, malty body and a long finish.\n\nHarvested from traditional and modern hives, strained once through cloth and jarred within days. Nothing added, nothing removed.",
                    'origin' => 'Tabora', 'tasting' => 'Malty, molasses and dried fruit, with a long warm finish.',
                    'type' => 'Raw', 'source' => 'Miombo forest', 'featured' => true, 'sale' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => $rawBadges,
                    'sizes' => $honey(30000),
                ],
                [
                    // The real Z&Z Asali product: copy, sizes and prices from the shop's poster.
                    'name' => 'Wildflower Raw Honey',
                    'short' => 'Raw, unheated honey from Tanzania’s forests: golden, full of flavour and never mixed with sugar.',
                    'description' => "Our honey is raw (never heated) and comes from Tanzania’s clean forests. It is never mixed with sugar or any chemicals.\n\nThis is real honey, with a distinctive taste and a golden colour. We collect it from local beekeepers in clean, safe ways to guarantee top quality.",
                    'origin' => 'Tanzania', 'tasting' => 'Golden, with a distinctive, naturally floral taste.',
                    'type' => 'Raw', 'source' => 'Wildflower', 'featured' => true, 'live' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE,
                    'badges' => ['100% natural', 'No added sugar', 'Unpasteurised', 'No additives'],
                    'photos' => ['zz-lineup', 'zz-1kg', 'zz-500g', 'zz-900g', 'zz-300g'],
                    'sizes' => [['300g', 300, 3500], ['500g', 500, 5000], ['900g', 900, 10000], ['1kg', 1000, 12000]],
                    'tiers' => ['500g' => [12 => 4500, 48 => 4000], '1kg' => [12 => 10500, 48 => 9500]],
                ],
                [
                    'name' => 'Acacia Honey',
                    'short' => 'Light, clear honey that stays liquid longer and never overpowers.',
                    'description' => "Pale and delicate, acacia honey is slow to crystallise, so it stays pourable for months. A favourite for tea, yoghurt and cheese boards.\n\nCollected from acacia stands on the Dodoma plateau during the short flowering window.",
                    'origin' => 'Dodoma', 'tasting' => 'Delicate vanilla and blossom, very smooth.',
                    'type' => 'Raw', 'source' => 'Acacia', 'featured' => true, 'stock' => ['250g' => 4],
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => $rawBadges,
                    'sizes' => $honey(34000),
                ],
                [
                    'name' => 'Sunflower Honey',
                    'short' => 'Bright yellow honey that sets to a soft, creamy texture.',
                    'description' => "Harvested from the sunflower fields of Singida, this honey is sunshine yellow and sets naturally to a fine, spreadable crystal.\n\nMild and buttery, it is a good first raw honey for anyone new to the real thing.",
                    'origin' => 'Singida', 'tasting' => 'Buttery, mild, with a slightly tangy edge.',
                    'type' => 'Raw', 'source' => 'Sunflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => $rawBadges,
                    'sizes' => $honey(27000),
                ],
                [
                    'name' => 'Citrus Blossom Honey',
                    'short' => 'Light amber honey with a fresh orange-blossom aroma.',
                    'description' => "When the orange and lemon groves near Tanga flower, our bees get to work. The honey is light amber with an unmistakable citrus-blossom perfume.\n\nLovely over pancakes, in dressings and with a squeeze of lemon in hot water.",
                    'origin' => 'Tanga', 'tasting' => 'Orange blossom, light citrus zest, gentle sweetness.',
                    'type' => 'Raw', 'source' => 'Citrus',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => $rawBadges,
                    'sizes' => $honey(32000),
                ],
                [
                    'name' => 'Baobab Blossom Honey',
                    'short' => 'A rare, earthy honey from bees foraging on flowering baobab trees.',
                    'description' => "Baobabs flower for only a short time each year, and only at night. Our hives near Lindi catch that brief flow, giving a limited honey with a distinctive, earthy depth.\n\nSmall batches only: when it is gone, it is gone until next season.",
                    'origin' => 'Lindi', 'tasting' => 'Earthy caramel with a faint tangy note.',
                    'type' => 'Raw', 'source' => 'Baobab', 'stock' => ['5 L' => 0],
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => [...$rawBadges, 'Limited harvest'],
                    'sizes' => $honey(36000),
                ],
                [
                    'name' => 'Kilimanjaro Highland Honey',
                    'short' => 'Cool-climate honey from hives on the slopes of Kilimanjaro.',
                    'description' => "Hives placed between the coffee shambas and the montane forest edge collect nectar from a mix of highland flowers and herbs.\n\nThe cooler climate gives a slower, more aromatic honey with a herbal lift.",
                    'origin' => 'Kilimanjaro', 'tasting' => 'Herbal, cool and honeyed, like a good tea.',
                    'type' => 'Raw', 'source' => 'Highland', 'featured' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => $rawBadges,
                    'sizes' => $honey(35000),
                ],
                [
                    'name' => 'Creamed Wildflower Honey',
                    'short' => 'Whipped for a smooth, spreadable texture that never drips.',
                    'description' => "Our wildflower honey, gently whipped so it sets into a fine, velvety cream. Spreads like butter and stays where you put it.\n\nNo additives: the creaminess comes from controlled natural crystallisation.",
                    'origin' => 'Morogoro', 'tasting' => 'Sweet, velvety, fudge-like.',
                    'type' => 'Creamed', 'source' => 'Wildflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['No additives', 'Traceable source'],
                    'sizes' => $honey(28000, bulk: false),
                ],
            ],

            'honeycomb-and-comb-honey' => [
                [
                    'name' => 'Whole Honeycomb Slab',
                    'short' => 'Honey the way the bees made it, still sealed in the comb.',
                    'description' => "A cut slab of natural wildflower honeycomb: wax, honey and all. Eat it as it is, spread it on warm toast, or set it on a cheese board.\n\nThe wax cappings are edible and completely natural.",
                    'origin' => 'Morogoro', 'tasting' => 'Fresh honey with a soft waxy chew.',
                    'type' => 'Comb', 'source' => 'Wildflower', 'featured' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Straight from the hive', 'No additives'],
                    'sizes' => [['200g', 200, 18000], ['400g', 400, 32000]],
                ],
                [
                    'name' => 'Comb in Honey Jar',
                    'short' => 'A piece of comb floating in golden wildflower honey.',
                    'description' => "The best of both: a generous chunk of comb set in a jar of liquid raw honey, so you can pour some and chew some.\n\nMakes a striking gift.",
                    'origin' => 'Morogoro', 'tasting' => 'Sweet, floral, with a waxy bite.',
                    'type' => 'Comb', 'source' => 'Wildflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Straight from the hive'],
                    'sizes' => [['350g', 350, 22000], ['700g', 700, 40000]],
                ],
                [
                    'name' => 'Acacia Honeycomb Square',
                    'short' => 'A delicate square of pale acacia comb, individually boxed.',
                    'description' => "Pale, delicate acacia honey in thin, tender comb. Each square is cut by hand and boxed to protect it.\n\nBest eaten within a few weeks for the softest comb.",
                    'origin' => 'Dodoma', 'tasting' => 'Light vanilla and blossom, very tender comb.',
                    'type' => 'Comb', 'source' => 'Acacia',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Straight from the hive'],
                    'sizes' => [['250g', 250, 28000]],
                ],
            ],

            'infused-and-flavoured-honey' => [
                [
                    'name' => 'Ginger Infused Honey',
                    'short' => 'Raw wildflower honey infused with fresh ginger.',
                    'description' => "Slices of fresh ginger steeped in raw honey until the two become one. Warming, zesty and built for a mug of hot water and lemon.\n\nAlso excellent on grilled chicken and in stir-fry glazes.",
                    'origin' => 'Morogoro', 'tasting' => 'Warm, peppery ginger over floral sweetness.',
                    'type' => 'Infused', 'source' => 'Wildflower', 'featured' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Raw honey base', 'No artificial flavours'],
                    'sizes' => $honey(34000, bulk: false),
                ],
                [
                    'name' => 'Cinnamon Infused Honey',
                    'short' => 'Raw honey slowly infused with Zanzibar cinnamon.',
                    'description' => "Cinnamon bark steeped in raw wildflower honey for two weeks. Sweet, spicy and aromatic.\n\nStir into porridge, drizzle on baked fruit, or spoon into warm milk.",
                    'origin' => 'Morogoro', 'tasting' => 'Sweet cinnamon spice, cosy and warm.',
                    'type' => 'Infused', 'source' => 'Wildflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Raw honey base', 'No artificial flavours'],
                    'sizes' => $honey(34000, bulk: false),
                ],
                [
                    'name' => 'Lemon Zest Honey',
                    'short' => 'Raw honey brightened with sun-dried lemon zest.',
                    'description' => "Citrus honey lifted with zest from locally grown lemons. Tangy, sweet and very refreshing.\n\nA natural for iced tea, salad dressing and fish marinades.",
                    'origin' => 'Tanga', 'tasting' => 'Bright lemon zest over gentle honey.',
                    'type' => 'Infused', 'source' => 'Citrus',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Raw honey base', 'No artificial flavours'],
                    'sizes' => $honey(34000, bulk: false),
                ],
                [
                    'name' => 'Garlic Infused Honey',
                    'short' => 'Savoury-sweet honey for marinades, glazes and dressings.',
                    'description' => "Whole garlic cloves fermented gently in raw honey. The garlic mellows to a sweet, savoury depth that is fantastic in cooking.\n\nBrush on roast vegetables or use as a wing glaze.",
                    'origin' => 'Morogoro', 'tasting' => 'Mellow roasted garlic, sweet finish.',
                    'type' => 'Infused', 'source' => 'Wildflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Raw honey base', 'No artificial flavours'],
                    'sizes' => $honey(34000, bulk: false),
                ],
                [
                    'name' => 'Moringa Honey',
                    'short' => 'Raw honey blended with fine moringa leaf powder.',
                    'description' => "Moringa grows almost everywhere here, and its leaves make a fine green powder. We fold it into raw honey for an earthy, vibrant spread.\n\nTry it in smoothies or on toast.",
                    'origin' => 'Dodoma', 'tasting' => 'Green, earthy and slightly grassy over sweet honey.',
                    'type' => 'Infused', 'source' => 'Wildflower',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Raw honey base', 'No artificial flavours'],
                    'sizes' => $honey(36000, bulk: false),
                ],
            ],

            'bee-products' => [
                [
                    'name' => 'Propolis Tincture',
                    'short' => 'Alcohol-free propolis extract in a glass dropper bottle.',
                    'description' => "Propolis is the resin bees gather from trees and use to seal their hive. We extract it into a concentrated, alcohol-free tincture.\n\nSold as a natural hive product. This is not a medicine: ask your doctor before use if you are pregnant, allergic to bee products or on medication.",
                    'origin' => 'Tabora', 'tasting' => null,
                    'usage' => 'Shake well. Use as directed on the label. Keep in a cool, dark place. Do not use if you are allergic to bee products.',
                    'badges' => ['Lab tested', 'Alcohol-free'],
                    'sizes' => [['30 ml', 30, 18000], ['60 ml', 60, 32000]],
                ],
                [
                    'name' => 'Fresh Royal Jelly',
                    'short' => 'Fresh royal jelly, harvested in small batches and shipped chilled.',
                    'description' => "Royal jelly is the milky secretion nurse bees feed to their queen. It is harvested by hand in very small quantities, which is why it is precious.\n\nDelivered cold and best kept refrigerated.",
                    'origin' => 'Tabora',
                    'usage' => 'Keep refrigerated (2–5 °C) and use within 3 months of opening. Do not use if you are allergic to bee products.',
                    'badges' => ['Small batch', 'Lab tested'], 'stock' => ['20 g' => 3],
                    'sizes' => [['20 g', 20, 45000], ['50 g', 50, 100000]],
                ],
                [
                    'name' => 'Bee Pollen Granules',
                    'short' => 'Colourful pollen granules collected fresh at the hive entrance.',
                    'description' => "Bees pack pollen into tiny pellets on their legs, and our pollen traps gently collect a share. The granules are dried at low heat and jarred.\n\nSprinkle on yoghurt, oats, smoothie bowls or salads.",
                    'origin' => 'Morogoro',
                    'usage' => 'Store in a cool, dry place. Start with a small amount. Do not use if you are allergic to pollen or bee products.',
                    'badges' => ['Low-heat dried', 'No additives'],
                    'sizes' => [['150 g', 150, 16000], ['300 g', 300, 29000]],
                ],
                [
                    'name' => 'Pure Beeswax Block',
                    'short' => 'Filtered, unbleached beeswax for candles, balms and polishes.',
                    'description' => "Melted, filtered and poured into clean blocks. Unbleached and unscented, with the soft honey aroma of real beeswax.\n\nPerfect for making your own candles, lip balms, food wraps and wood polish.",
                    'origin' => 'Tabora',
                    'usage' => 'Melt gently in a double boiler. Never heat over direct flame.',
                    'badges' => ['Unbleached', 'Food safe'],
                    'sizes' => [['200 g', 200, 12000], ['500 g', 500, 26000]],
                ],
            ],

            'honey-based-products' => [
                [
                    'name' => 'Honey & Oat Soap',
                    'short' => 'Gentle handmade soap with raw honey and ground oats.',
                    'description' => "Cold-process soap made with raw honey, ground oats and shea butter. It lathers softly and leaves skin feeling clean, not tight.\n\nEach bar is cut and cured by hand for four weeks.",
                    'origin' => 'Dar es Salaam',
                    'usage' => 'For external use. Keep the bar dry between uses so it lasts longer.',
                    'badges' => ['Handmade', 'Palm-oil free'], 'featured' => true,
                    'sizes' => [['100 g', 100, 6000], ['3-bar pack', 300, 16000]],
                ],
                [
                    'name' => 'Beeswax Lip Balm',
                    'short' => 'Soothing lip balm made from beeswax, honey and shea butter.',
                    'description' => "Three simple ingredients in a pocket tube: beeswax, shea butter and a little honey. No petroleum, no synthetic fragrance.\n\nSmooth, glossy and long-lasting.",
                    'origin' => 'Dar es Salaam',
                    'usage' => 'Apply as needed. For external use only.',
                    'badges' => ['Handmade', 'Petroleum-free'],
                    'sizes' => [['10 g', 10, 4000], ['3-pack', 30, 10500]],
                ],
                [
                    'name' => 'Honey & Shea Skin Cream',
                    'short' => 'Rich everyday moisturiser with honey, shea butter and beeswax.',
                    'description' => "A thick, comforting cream for hands, elbows and dry skin. Honey and beeswax hold moisture; shea butter softens.\n\nMade in small batches with no parabens.",
                    'origin' => 'Dar es Salaam',
                    'usage' => 'Massage into clean, dry skin. For external use. Patch-test first if you have sensitive skin.',
                    'badges' => ['Handmade', 'Paraben-free'],
                    'sizes' => [['100 ml', 100, 18000], ['250 ml', 250, 38000]],
                ],
                [
                    'name' => 'Beeswax Pillar Candle',
                    'short' => 'Hand-poured beeswax candle that burns clean with a faint honey scent.',
                    'description' => "Pure beeswax candles burn longer and cleaner than paraffin, with a soft honey aroma and a warm, steady flame.\n\nHand-poured around a cotton wick.",
                    'origin' => 'Tabora',
                    'usage' => 'Trim the wick to 5 mm before each burn. Never leave a burning candle unattended.',
                    'badges' => ['100% beeswax', 'Hand-poured'],
                    'sizes' => [['Small', 150, 14000], ['Large', 400, 30000]],
                ],
                [
                    'name' => 'Raw Honey Vinegar',
                    'short' => 'Tangy, mellow vinegar fermented from raw honey.',
                    'description' => "Raw honey diluted, fermented and then aged into a mild, slightly sweet vinegar. Softer than wine vinegar, with a floral note.\n\nGreat in dressings, marinades and shrubs.",
                    'origin' => 'Morogoro',
                    'usage' => 'Shake gently. Refrigerate after opening. The cloudy "mother" is natural.',
                    'badges' => ['Unpasteurised'],
                    'sizes' => [['500 ml', 500, 14000]],
                ],
                [
                    'name' => 'Ginger & Lemongrass Honey Tea',
                    'short' => 'Caffeine-free tea sachets, sweetened with a touch of dried honey.',
                    'description' => "Whole ginger, lemongrass and a hint of dried honey in unbleached sachets. Warm, citrusy and comforting.\n\nBrews in five minutes.",
                    'origin' => 'Tanga',
                    'usage' => 'Steep one sachet in hot water for 5 minutes.',
                    'badges' => ['Caffeine-free'],
                    'sizes' => [['20 sachets', 40, 9000], ['50 sachets', 100, 20000]],
                ],
                [
                    'name' => 'Honey Drops',
                    'short' => 'Old-fashioned boiled sweets made with real honey.',
                    'description' => "Simple hard candy made from honey and a little lemon. Each drop is wrapped by hand.\n\nA good pocket sweet for the whole family.",
                    'origin' => 'Dar es Salaam',
                    'usage' => 'Store in a cool, dry place.',
                    'badges' => ['Made with real honey'],
                    'sizes' => [['200 g', 200, 5000], ['500 g', 500, 11500]],
                ],
            ],

            'gift-sets-and-hampers' => [
                [
                    'name' => 'Honey Tasting Trio',
                    'short' => 'Three 250 g jars: forest, wildflower and acacia, in a gift box.',
                    'description' => "A tasting flight for honey lovers: Tabora Forest, Wildflower and Acacia, side by side in a kraft gift box with a tasting card.\n\nThe easiest way to learn how different honeys taste.",
                    'origin' => 'Tabora · Morogoro · Dodoma',
                    'badges' => ['Gift-ready'], 'featured' => true,
                    'sizes' => [['Set of 3', 750, 26000]],
                ],
                [
                    'name' => 'Wellness Hamper',
                    'short' => 'Ginger honey, honey tea, lip balm and soap in a woven basket.',
                    'description' => "A cosy gift for someone who deserves a break: Ginger Infused Honey, Ginger & Lemongrass Tea, Beeswax Lip Balm and a bar of Honey & Oat Soap.\n\nPacked in a handwoven basket with a personal note if you like.",
                    'badges' => ['Gift-ready'],
                    'sizes' => [['Hamper', 900, 48000]],
                ],
                [
                    'name' => 'Deluxe Honey Hamper',
                    'short' => 'A generous collection of our best honeys and hive products.',
                    'description' => "The full Z&Z Asali experience: three raw honeys, a honeycomb slab, a beeswax candle and a jar of honey drops, packed in a wooden crate.\n\nThe premium hamper adds royal jelly and skin cream.",
                    'badges' => ['Gift-ready', 'Free gift note'], 'featured' => true,
                    'sizes' => [['Hamper', 2200, 95000], ['Premium hamper', 3200, 150000]],
                ],
            ],

            'wholesale-and-bulk' => [
                [
                    'name' => 'Wildflower Raw Honey 20 L Bucket',
                    'short' => 'Food-grade sealed bucket of raw wildflower honey for shops and kitchens.',
                    'description' => "Raw wildflower honey in a sealed, food-grade 20-litre bucket. Ideal for restaurants, bakeries, hotels and repackagers.\n\nBulk pricing applies from 5 buckets. Ask about regular delivery.",
                    'origin' => 'Morogoro',
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Food-grade packaging', 'Traceable source'],
                    'sizes' => [['20 L bucket', 28000, 220000]],
                    'tiers' => ['20 L bucket' => [5 => 205000, 10 => 195000]],
                    'type' => 'Raw', 'source' => 'Wildflower',
                ],
                [
                    'name' => 'Wildflower Raw Honey 200 L Drum',
                    'short' => 'Drum quantities for manufacturers and large distributors.',
                    'description' => "A full 200-litre drum of raw wildflower honey. For processors, distributors and export buyers.\n\nApproved wholesale accounts only. Certificates of analysis available on request.",
                    'origin' => 'Morogoro', 'wholesale_only' => true,
                    'nutrition' => self::HONEY_NUTRITION, 'usage' => self::HONEY_USAGE, 'badges' => ['Certificate of analysis'],
                    'sizes' => [['200 L drum', 280000, 1900000]],
                    'tiers' => ['200 L drum' => [3 => 1800000]],
                    'type' => 'Raw', 'source' => 'Wildflower',
                ],
                [
                    'name' => 'Bulk Beeswax Blocks (5 kg)',
                    'short' => 'Filtered beeswax in 5 kg lots for candle and cosmetic makers.',
                    'description' => "Clean, filtered, unbleached beeswax in 5 kg blocks, sold to candle makers, cosmetic producers and wrap makers.\n\nApproved wholesale accounts only.",
                    'origin' => 'Tabora', 'wholesale_only' => true,
                    'usage' => 'Melt gently in a double boiler. Never heat over direct flame.', 'badges' => ['Unbleached'],
                    'sizes' => [['5 kg', 5000, 110000]],
                    'tiers' => ['5 kg' => [5 => 100000, 10 => 92000]],
                ],
            ],

            'beekeeping-supplies' => [
                [
                    'name' => 'Stainless Bee Smoker',
                    'short' => 'Durable stainless-steel smoker with a heat shield and bellows.',
                    'description' => "A hard-wearing smoker with a wide firebox that burns steadily for hours. The heat shield protects hands and the hook clips to the hive.\n\nFuel it with dry grass, cardboard or pine needles.",
                    'badges' => ['Stainless steel'],
                    'sizes' => [['Standard', 1200, 45000]],
                ],
                [
                    'name' => 'Hive Tool',
                    'short' => 'Flat-bar hive tool for prying frames and scraping propolis.',
                    'description' => "A tough, forged hive tool with a scraper on one end and a hooked lever on the other. The one tool every beekeeper carries.\n\nPowder-coated to resist rust.",
                    'sizes' => [['Standard', 400, 15000]],
                ],
                [
                    'name' => 'Ventilated Bee Suit',
                    'short' => 'Three-layer ventilated suit with a zip-on veil.',
                    'description' => "A breathable, sting-resistant suit for hot climates. The three mesh layers keep you cool while stopping stingers, and the zip-on veil gives a clear view.\n\nElasticated cuffs and ankles keep bees out.",
                    'sizes' => [['M', 1400, 90000], ['L', 1500, 90000], ['XL', 1600, 95000]],
                ],
                [
                    'name' => 'Kenya Top-Bar Hive',
                    'short' => 'Low-cost, easy-to-manage top-bar hive suited to local conditions.',
                    'description' => "The Kenya top-bar hive is a trusted, affordable design for small-scale beekeepers. No heavy lifting, and the comb stays natural.\n\nSupplied with 28 top bars and a roof.",
                    'sizes' => [['Assembled', 15000, 180000], ['Flat-pack', 12000, 150000]],
                ],
            ],
        ];
    }

    private function round500(float|int $value, bool $floor = false): int
    {
        $steps = $value / 500;

        return (int) (($floor ? floor($steps) : round($steps)) * 500);
    }
}
