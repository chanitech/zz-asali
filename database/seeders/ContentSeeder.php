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
    public function run(): void
    {
        $this->pages();
        $this->faqs();
        $this->apiaries();
        $this->banners();
        $this->testimonials();
    }

    private function pages(): void
    {
        $pages = [
            'about-us' => ['About us', "<p>Golden Hive started with a handful of hives and a simple idea: honey should taste like where it comes from. Today we work with local beekeepers to bring raw, unfiltered honey and hive products from the apiary to your table.</p><p>Every jar can be traced back to the apiary and the harvest that produced it. We never heat above hive temperature, never blend in syrups and never add anything. What you taste is what the bees made.</p><p>We pay our beekeepers fairly and train new ones, because healthy bees need people who care for them.</p>"],
            'shipping-returns' => ['Shipping & returns', "<h2>Delivery</h2><p>Orders are packed within one working day. Delivery within Dar es Salaam takes the same or next day. Other regions take 2–4 days by bus parcel or 1–2 days by courier. Delivery fees are shown at checkout, and orders over the free-shipping threshold ship free.</p><h2>Damaged or wrong items</h2><p>If anything arrives damaged or is not what you ordered, message us within 48 hours with a photo and we will replace or refund it.</p><h2>Returns</h2><p>Because honey is a food product, we cannot accept returns of opened jars. Unopened, sealed products can be returned within 7 days in their original packaging.</p>"],
            'privacy-policy' => ['Privacy policy', "<p>We collect only the information needed to process your order and to contact you about it: your name, phone number, email address and delivery address. Payment details are handled by our payment providers and are never stored on our servers.</p><p>We do not sell your data. You can ask us at any time to export or delete the information we hold about you.</p><p><em>This is placeholder text. Replace it with a policy reviewed for your jurisdiction before launch.</em></p>"],
            'terms-and-conditions' => ['Terms & conditions', "<p>By placing an order you agree to pay the price shown at checkout and to provide accurate delivery details. Prices include applicable taxes unless stated otherwise. We reserve the right to cancel an order if an item is unavailable, in which case you will be refunded in full.</p><p>Honey is a natural product: colour, flavour and crystallisation vary between harvests and are not defects.</p><p><em>This is placeholder text. Replace it with terms reviewed for your jurisdiction before launch.</em></p>"],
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

        Banner::create([
            'placement' => BannerPlacement::HomeHero,
            'title' => 'Honey the way the bees made it',
            'subtitle' => 'Raw, unfiltered and traceable to the apiary. Delivered to your door.',
            'cta_label' => 'Shop honey', 'cta_url' => '/shop',
        ]);

        Banner::create([
            'placement' => BannerPlacement::HomePromo,
            'title' => 'Buying in bulk?',
            'subtitle' => 'Buckets and drums for shops, hotels and restaurants, with tiered pricing.',
            'cta_label' => 'Wholesale enquiry', 'cta_url' => '/wholesale',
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
