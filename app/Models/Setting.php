<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['key', 'value', 'group'])]
class Setting extends Model implements HasMedia
{
    use InteractsWithMedia;

    private const CACHE_KEY = 'settings.all';

    /** The one row the shop logo attaches to; it holds no value of its own. */
    private const LOGO_KEY = 'site.logo';

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('header')
            ->format('webp')
            ->fit(Fit::Max, 320, 96)
            ->performOnCollections('logo');
    }

    public static function logoUrl(string $conversion = 'header'): ?string
    {
        $row = static::query()->where('key', self::LOGO_KEY)->first();
        $url = $row?->getFirstMediaUrl('logo', $conversion);

        return filled($url) ? $url : null;
    }

    /** The row the admin's logo uploader is bound to, created on first use. */
    public static function logoRow(): self
    {
        return static::query()->firstOrCreate(['key' => self::LOGO_KEY], ['group' => 'general', 'value' => null]);
    }

    protected function casts(): array
    {
        return ['value' => 'json'];
    }

    protected static function booted(): void
    {
        $flush = fn () => Cache::forget(self::CACHE_KEY);

        static::saved($flush);
        static::deleted($flush);
    }

    /** @return array<string, mixed> */
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        return static::values()[$key] ?? $default;
    }

    /**
     * A setting in the visitor's language: `{key}_{locale}` (e.g. `shop.tagline_sw`)
     * when it is filled in, otherwise the English `{key}`.
     */
    public static function translated(string $key, mixed $default = null): mixed
    {
        $locale = app()->getLocale();

        if ($locale !== 'en' && filled($translated = static::value("{$key}_{$locale}"))) {
            return $translated;
        }

        return static::value($key, $default);
    }

    /** Where the shop's own alerts (new orders, late payments) are emailed. */
    public static function shopEmail(): string
    {
        return (string) (static::value('contact.email') ?: config('mail.from.address'));
    }

    public static function put(string $key, mixed $value, string $group = 'general'): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
    }

    /** @param array<string, mixed> $values */
    public static function putMany(array $values, string $group = 'general'): void
    {
        foreach ($values as $key => $value) {
            static::put($key, $value, $group);
        }
    }
}
