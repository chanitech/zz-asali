<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A filterable facet such as "Honey type" or "Floral source". Named
 * ProductAttribute to avoid clashing with Eloquent's Attribute cast class.
 */
#[Table('attributes')]
#[Guarded([])]
#[RouteKey('slug')]
class ProductAttribute extends Model
{
    use HasSlug, HasTranslations;

    protected function casts(): array
    {
        return ['is_filterable' => 'boolean'];
    }

    public function values(): HasMany
    {
        return $this->hasMany(AttributeValue::class, 'attribute_id')->orderBy('sort_order')->orderBy('value');
    }
}
