<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Fills a unique `slug` from the model's `name` (or `title`) when it is blank.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function (Model $model) {
            if (filled($model->slug)) {
                return;
            }

            $source = $model->slugSource();

            if (filled($model->{$source})) {
                $model->slug = static::uniqueSlug($model->{$source}, $model->getKey());
            }
        });
    }

    protected function slugSource(): string
    {
        return $this->getAttribute('name') !== null ? 'name' : 'title';
    }

    protected static function uniqueSlug(string $value, mixed $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'item';
        $slug = $base;
        $i = 2;

        // Global scopes are dropped so soft-deleted rows still block their slug.
        while (static::query()
            ->withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
