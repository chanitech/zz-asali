<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;

/**
 * Storefront language rules.
 *
 * Shoppers: ?lang= → session → their account → cookie → the default (Kiswahili unless the admin changes it).
 * Admin panel: always English, since its screens are not translated.
 */
class Locale
{
    public const COOKIE = 'locale';

    /** @return list<string> */
    public static function supported(): array
    {
        return array_keys(config('app.locales', ['en' => []]));
    }

    public static function isSupported(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::supported(), true);
    }

    public static function default(): string
    {
        foreach ([Setting::value('shop.default_locale'), config('shop.default_locale')] as $locale) {
            if (self::isSupported($locale)) {
                return $locale;
            }
        }

        return 'en';
    }

    /** The admin panel, including Livewire requests made from its pages. */
    public static function isAdminArea(Request $request): bool
    {
        $path = $request->hasHeader('X-Livewire')
            ? ltrim((string) parse_url((string) $request->headers->get('referer'), PHP_URL_PATH), '/')
            : $request->path();

        return (bool) preg_match('#^admin(/|$)#', $path);
    }

    /**
     * Language to record on a customer's order, so emails sent later (often by an
     * admin action or a scheduled job) reach them in the language they shopped in.
     */
    public static function forCustomer(): string
    {
        return self::isAdminArea(request()) ? self::default() : app()->getLocale();
    }
}
