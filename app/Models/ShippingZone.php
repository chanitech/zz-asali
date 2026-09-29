<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded([])]
class ShippingZone extends Model
{
    use HasFactory, HasTranslations;

    protected function casts(): array
    {
        return ['regions' => 'array', 'is_active' => 'boolean'];
    }

    public function methods(): HasMany
    {
        return $this->hasMany(ShippingMethod::class)->orderBy('sort_order');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }

    /** A zone with no regions is the catch-all for everywhere not listed elsewhere. */
    public function isCatchAll(): bool
    {
        return empty($this->regions);
    }

    public function covers(?string $region): bool
    {
        if ($this->isCatchAll()) {
            return true;
        }

        return $region !== null
            && in_array(mb_strtolower(trim($region)), array_map('mb_strtolower', $this->regions), true);
    }
}
