<?php

namespace Database\Seeders;

use App\Enums\BannerPlacement;
use App\Models\Apiary;
use App\Models\Banner;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    /** Home slider copy, taken from the Z&Z Asali poster. */
    public const HERO_SLIDES = [
        [
            'eyebrow' => 'Pure wildflower honey',
            'title' => 'Raw honey from *Tanzania’s forests*',
            'subtitle' => 'Unheated and never mixed with sugar or chemicals: golden honey collected from local beekeepers.',
            'cta_label' => 'Shop honey', 'cta_url' => '/shop',
            'secondary_cta_label' => 'Our story', 'secondary_cta_url' => '/pages/about-us',
        ],
        [
            'eyebrow' => 'From 300 g to 1 kg',
            'title' => 'A jar for *every home*',
            'subtitle' => 'Squeeze bottles for the table and family jars for the week, delivered across Dar es Salaam and the whole country.',
            'cta_label' => 'See prices', 'cta_url' => '/shop',
            'secondary_cta_label' => 'Order on WhatsApp', 'secondary_cta_url' => 'https://wa.me/255716086246',
        ],
        [
            'eyebrow' => 'In honey there is healing',
            'title' => 'Good for health, *good for life*',
            'subtitle' => 'Rich in natural enzymes, vitamins and minerals that support your body and strengthen your immunity.',
            'cta_label' => 'Why our honey', 'cta_url' => '/#why',
            'secondary_cta_label' => 'Wholesale & bulk', 'secondary_cta_url' => 'https://wa.me/255716086246',
        ],
    ];

    public function run(): void
    {
        $this->pages();
        $this->faqs();
        $this->banners();

        // Apiary figures and customer quotes are invented demo content: never on a live shop.
        if (! app()->isProduction()) {
            $this->apiaries();
            $this->testimonials();
        }
    }

    private function pages(): void
    {
        $pages = [
            'about-us' => ['About us', "Z&Z Asali started with a simple belief: honey should taste like the forest it came from. We work with local beekeepers across Tanzania to bring raw, unheated honey from the hive to your table, with nothing added and nothing taken away.\n\nEvery jar is 100% natural: no sugar, no syrups, no heat processing. What you taste is exactly what the bees made, with the golden colour and distinct flavour that only truly raw honey has.\n\nWe pay our beekeepers fairly and work only with clean, safe harvesting methods, because honey this good starts with bees — and people — who are cared for."],
            'shipping-returns' => ['Shipping & returns', "## Delivery\n\nOrders are packed within one working day. Delivery within Dar es Salaam takes the same or next day. Other regions take 2–4 days by bus parcel or 1–2 days by courier. Delivery fees are shown at checkout, and orders over the free-shipping threshold ship free.\n\n## Damaged or wrong items\n\nIf anything arrives damaged or is not what you ordered, message us within 48 hours with a photo and we will replace or refund it.\n\n## Returns\n\nBecause honey is a food product, we cannot accept returns of opened jars. Unopened, sealed products can be returned within 7 days in their original packaging."],
            'privacy-policy' => ['Privacy policy', "We collect only the information needed to process your order and to contact you about it: your name, phone number, email address and delivery address. Payment details are handled by our payment providers and are never stored on our servers.\n\nWe do not sell your data. You can ask us at any time to export or delete the information we hold about you.\n\n*This is placeholder text. Replace it with a policy reviewed for your jurisdiction before launch.*"],
            'terms-and-conditions' => ['Terms & conditions', "By placing an order you agree to pay the price shown at checkout and to provide accurate delivery details. Prices include applicable taxes unless stated otherwise. We reserve the right to cancel an order if an item is unavailable, in which case you will be refunded in full.\n\nHoney is a natural product: colour, flavour and crystallisation vary between harvests and are not defects.\n\n*This is placeholder text. Replace it with terms reviewed for your jurisdiction before launch.*"],
        ];

        foreach ($pages as $slug => [$title, $body]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'body' => $body, 'is_published' => true]);
        }
    }

    private function faqs(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        $faqs = [
            ['Ordering', 'Is your honey really raw?', 'Yes. We strain it once through cloth to remove wax and debris, and we never heat it above hive temperature. Nothing is added and nothing is removed.'],
            ['Honey', 'Why has my honey turned thick or grainy?', 'That is crystallisation, a natural process, and it is a sign the honey has not been over-processed. Stand the jar in warm water (below 40 °C) and stir until it runs again.'],
            ['Honey', 'How long does honey keep?', 'Sealed and stored in a cool, dry place, honey keeps for years. We print a best-before date on each jar for quality, not safety.'],
            ['Honey', 'Can I give honey to my baby?', 'No. Honey should not be given to children under 12 months old.'],
            ['Ordering', 'How can I pay?', 'You can pay by mobile money, by card, or in cash on delivery, depending on your area.'],
            ['Delivery', 'Do you deliver outside Dar es Salaam?', 'Yes, we deliver to all regions by bus parcel or courier. The fee and estimated time are shown at checkout.'],
            ['Wholesale', 'Do you sell in bulk to shops and restaurants?', 'Yes. Apply for a wholesale account or send us an enquiry, and we will confirm bulk prices and regular delivery options.'],
            ['Ordering', 'Can I cancel or change my order?', 'Message us as soon as possible on WhatsApp. Once an order has shipped it can no longer be changed.'],
        ];

        foreach ($faqs as $i => [$category, $question, $answer]) {
            Faq::create(['category' => $category, 'question' => $question, 'answer' => $answer, 'sort_order' => $i]);
        }
    }

    private function apiaries(): void
    {
        $apiaries = [
            ['Tabora Miombo Apiary', 'Tabora', 'Deep in the miombo woodland, our beekeepers manage traditional and modern hives among flowering trees. This is where our dark forest honey and most of our beeswax come from.', -5.0167, 32.8000, 420, 18, 2016],
            ['Morogoro Foothills Apiary', 'Morogoro', 'Hives along the Uluguru foothills catch a rich mix of wildflowers year-round. This is home to our wildflower and infused honeys.', -6.8211, 37.6600, 260, 11, 2019],
            ['Singida Sunflower Fields', 'Singida', 'Our partner farmers host hives at the edge of their sunflower fields, which pollinate the crop in return for the honey harvest.', -4.8163, 34.7500, 180, 9, 2021],
        ];

        foreach ($apiaries as $i => [$name, $region, $description, $lat, $lng, $hives, $keepers, $year]) {
            Apiary::firstOrCreate(['name' => $name], [
                'region' => $region, 'description' => $description, 'latitude' => $lat, 'longitude' => $lng,
                'hives_count' => $hives, 'beekeepers_count' => $keepers, 'established_year' => $year, 'sort_order' => $i,
            ]);
        }
    }

    private function banners(): void
    {
        if (Banner::query()->exists()) {
            return;
        }

        foreach (self::HERO_SLIDES as $order => $slide) {
            Banner::create(['placement' => BannerPlacement::HomeHero, 'sort_order' => $order + 1, ...$slide]);
        }

        Banner::create([
            'placement' => BannerPlacement::HomePromo,
            'title' => 'Buying in bulk?',
            'subtitle' => 'Buckets and drums for shops, hotels and restaurants, with tiered pricing.',
            'cta_label' => 'Wholesale enquiry', 'cta_url' => 'https://wa.me/255716086246',
        ]);
    }

    private function testimonials(): void
    {
        if (Testimonial::query()->exists()) {
            return;
        }

        $items = [
            ['Amina J.', 'Dar es Salaam', 'I finally know what real honey tastes like. The forest honey is my morning ritual now, and my kids will not eat anything else.', 5],
            ['Daniel M.', 'Arusha', 'Ordered a hamper for my mother and she called me in tears. Beautifully packed, and it arrived in two days.', 5],
            ['Chef Baraka', 'Mama Lishe Groceries', 'We buy the 20-litre buckets every month. Consistent quality, fair bulk pricing and they always deliver on time.', 5],
            ['Neema K.', 'Moshi', 'The ginger honey is fantastic in hot water. I was sceptical about buying honey online, but the quality is real.', 4],
            ['Joseph T.', 'Mwanza', 'Love that I can see which apiary my honey came from. The honeycomb is a treat.', 5],
        ];

        foreach ($items as $i => [$name, $location, $quote, $rating]) {
            Testimonial::create(compact('name', 'location', 'quote', 'rating') + ['sort_order' => $i]);
        }
    }
}
