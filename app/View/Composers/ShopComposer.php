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
            'logoUrl' => Setting::logoUrl(),
            'tagline' => Setting::translated('shop.tagline', ''),
            'description' => Setting::translated('seo.default_description', ''),
            'announcement' => Setting::translated('shop.announcement') ?: __('Free delivery on larger orders · Raw honey straight from the apiary'),
            'email' => Setting::value('contact.email'),
            'phone' => Setting::value('contact.phone'),
            'whatsapp' => Setting::value('contact.whatsapp', config('shop.whatsapp_number')),
            'address' => Setting::value('contact.address'),
            'hours' => Setting::translated('contact.hours'),
            'social' => array_filter([
                'Facebook' => Setting::value('social.facebook'),
                'Instagram' => Setting::value('social.instagram'),
                'TikTok' => Setting::value('social.tiktok'),
                'YouTube' => Setting::value('social.youtube'),
            ]),
        ]);
    }

    /**
     * Cached with every language's names; the visitor's is picked per request.
     *
     * @return array<int, array{name: string, slug: string}>
     */
    private function navCategories(): array
    {
        $locale = app()->getLocale();

        return once(fn (): array => array_map(
            fn (array $category): array => [
                'name' => filled($translated = $category['translations'][$locale]['name'] ?? null) ? $translated : $category['name'],
                'slug' => $category['slug'],
            ],
            Cache::remember(
                self::NAV_CACHE_KEY,
                now()->addHour(),
                fn (): array => Category::query()->active()->ordered()->get(['name', 'slug', 'translations'])->toArray(),
            ),
        ));
    }
}
