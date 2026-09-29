<?php

namespace App\Models\Concerns;

/**
 * Per-language copies of text columns, stored as {"sw": {"name": "..."}} in a
 * `translations` JSON column. The plain column is the English text and the
 * fallback whenever a translation is missing.
 *
 *   $product->tr('name')        // in the current app locale
 *   $product->tr('name', 'en')
 */
trait HasTranslations
{
    public function initializeHasTranslations(): void
    {
        $this->mergeCasts(['translations' => 'array']);
    }

    public function tr(string $attribute, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();
        $value = $this->translations[$locale][$attribute] ?? null;

        return filled($value) ? $value : $this->getAttribute($attribute);
    }

    /** Replace one locale's translations; blank values are dropped so they fall back. */
    public function setTranslations(string $locale, array $values): static
    {
        $clean = array_filter($values, fn ($value) => filled($value));
        $all = (array) $this->translations;

        if ($clean === []) {
            unset($all[$locale]);
        } else {
            $all[$locale] = $clean;
        }

        $this->translations = $all ?: null;

        return $this;
    }
}
