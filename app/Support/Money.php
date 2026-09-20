<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Money is stored as an integer in the currency's smallest unit. This class
 * converts to and from display values and formats them for the storefront.
 */
class Money
{
    public static function currency(): string
    {
        return strtoupper((string) (Setting::value('shop.currency') ?: config('shop.currency')));
    }

    public static function decimals(?string $currency = null): int
    {
        return config('shop.currencies.'.($currency ?? static::currency()).'.decimals', 2);
    }

    public static function symbol(?string $currency = null): string
    {
        $currency ??= static::currency();

        return config("shop.currencies.{$currency}.symbol", $currency);
    }

    public static function format(int $amount, ?string $currency = null): string
    {
        $currency ??= static::currency();
        $decimals = static::decimals($currency);
        $value = $amount / (10 ** $decimals);

        return static::symbol($currency).' '.number_format($value, $decimals);
    }

    /** Converts a user-entered amount (e.g. 12.50) to minor units (1250). */
    public static function toMinor(float|int|string $major, ?string $currency = null): int
    {
        return (int) round(((float) $major) * (10 ** static::decimals($currency)));
    }

    public static function toMajor(int $minor, ?string $currency = null): float
    {
        return $minor / (10 ** static::decimals($currency));
    }
}
