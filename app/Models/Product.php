<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Guarded([])]
#[RouteKey('slug')]
class Product extends Model implements HasMedia
{
    use HasFactory, HasSlug, HasTranslations, InteractsWithMedia, SoftDeletes;

    /** Mirrors the column defaults so a freshly created model matches what the database holds. */
    protected $attributes = [
        'is_active' => true,
        'is_featured' => false,
        'is_wholesale_only' => false,
        'rating_average' => 0,
        'rating_count' => 0,
        'units_sold' => 0,
    ];

    protected function casts(): array
    {
        return [
            'badges' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_wholesale_only' => 'boolean',
            'rating_average' => 'float',
        ];
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images');
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->format('webp')
            ->fit(Fit::Crop, 400, 400)
            ->performOnCollections('images');

        $this->addMediaConversion('card')
            ->format('webp')
            ->fit(Fit::Crop, 800, 800)
            ->withResponsiveImages()
            ->performOnCollections('images');

        $this->addMediaConversion('large')
            ->format('webp')
            ->fit(Fit::Max, 1400, 1400)
            ->performOnCollections('images');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order')->orderBy('price');
    }

    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')->withTimestamps();
    }

    /** Visible in the storefront: the product and its category are both switched on. */
    public function scopeActive(Builder $query): void
    {
        $query->where('products.is_active', true)
            ->whereHas('category', fn (Builder $q) => $q->where('is_active', true));
    }

    /**
     * Wholesale-only products are listed to approved wholesale accounts alone.
     */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if (! $user?->isWholesale()) {
            $query->where('products.is_wholesale_only', false);
        }
    }

    /**
     * Loads everything a product card renders, in a fixed number of queries.
     */
    public function scopeForCards(Builder $query): void
    {
        $query->with([
            'category:id,name,slug,translations',
            'variants' => fn ($variants) => $variants->where('is_active', true),
            'media',
        ]);
    }

    /**
     * Matches whole words and word prefixes in the name and descriptions (FULLTEXT),
     * and any substring of the name. The name match also covers words shorter than
     * InnoDB's minimum indexed token size.
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = trim($term);
        $prefixes = collect(preg_split('/[^\p{L}\p{N}]+/u', $term, -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn (string $word) => mb_strlen($word) >= 3)
            ->map(fn (string $word) => '+'.$word.'*')
            ->implode(' ');

        $query->where(function (Builder $query) use ($term, $prefixes) {
            if ($prefixes !== '') {
                $query->whereRaw('MATCH(products.name, products.short_description, products.description) AGAINST (? IN BOOLEAN MODE)', [$prefixes]);
            }

            $like = '%'.addcslashes($term, '%_\\').'%';

            // Translated names and descriptions (e.g. Kiswahili) live in the JSON column.
            $query->orWhere('products.name', 'like', $like)
                ->orWhere('products.translations', 'like', $like);
        });
    }

    public function scopeOrderByRelevance(Builder $query, string $term): void
    {
        $query->orderByRaw('MATCH(products.name, products.short_description, products.description) AGAINST (? IN NATURAL LANGUAGE MODE) DESC', [trim($term)]);
    }

    /** Whether shoppers can see this product: it and its category are switched on. */
    public function isPublished(): bool
    {
        return $this->is_active && $this->category->is_active;
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    /** At least one active variant has stock. (Not `inStock`: that name belongs to the accessor below.) */
    public function scopeAvailable(Builder $query): void
    {
        $query->whereHas('variants', fn (Builder $q) => $q->where('is_active', true)->where('stock', '>', 0));
    }

    /** Lowest active variant price. Load `variants` first to avoid a query per product. */
    protected function priceFrom(): Attribute
    {
        return Attribute::get(fn () => $this->variants->where('is_active', true)->min('price'));
    }

    protected function inStock(): Attribute
    {
        return Attribute::get(fn () => $this->variants->where('is_active', true)->where('stock', '>', 0)->isNotEmpty());
    }

    /** Recomputes the cached rating figures from approved reviews. */
    public function refreshRatingStats(): void
    {
        $approved = $this->reviews()->where('status', ReviewStatus::Approved);

        $this->forceFill([
            'rating_average' => round((float) $approved->avg('rating'), 2),
            'rating_count' => $approved->count(),
        ])->saveQuietly();
    }
}
