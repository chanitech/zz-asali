<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/**
 * Supplies the storefront chrome (layout, header, footer) with site settings and the category menu.
 */
class ShopComposer
{
    public const NAV_CACHE_KEY = 'shop.nav_categories';

    public function compose(View $view): void
    {
        $view->with([
            'site' => $this->site(),
            'navCategories' => $this->navCategories(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function site(): array
    {
        return once(fn (): array => [
            'name' => Setting::value('shop.name', config('app.name')),
            'tagline' => Setting::value('shop.tagline', ''),
            'description' => Setting::value('seo.default_description', ''),
            'announcement' => Setting::value('shop.announcement', 'Free delivery on larger orders · Raw honey straight from the apiary'),
            'email' => Setting::value('contact.email'),
            'phone' => Setting::value('contact.phone'),
            'whatsapp' => Setting::value('contact.whatsapp', config('shop.whatsapp_number')),
            'address' => Setting::value('contact.address'),
            'hours' => Setting::value('contact.hours'),
            'social' => array_filter([
                'Facebook' => Setting::value('social.facebook'),
                'Instagram' => Setting::value('social.instagram'),
                'TikTok' => Setting::value('social.tiktok'),
                'YouTube' => Setting::value('social.youtube'),
            ]),
        ]);
    }

    /**
     * @return array<int, array{name: string, slug: string}>
     */
    private function navCategories(): array
    {
        return once(fn (): array => Cache::remember(
            self::NAV_CACHE_KEY,
            now()->addHour(),
            fn (): array => Category::query()->active()->ordered()->get(['name', 'slug'])->toArray(),
        ));
    }
}
