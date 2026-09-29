<?php

namespace Tests\Feature\Models\Concerns;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasTranslationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_translation_for_the_current_language(): void
    {
        $product = Product::factory()->create(['name' => 'Acacia Honey', 'translations' => ['sw' => ['name' => 'Asali ya Mikakaya']]]);
        app()->setLocale('sw');

        $this->assertSame('Asali ya Mikakaya', $product->tr('name'));
        $this->assertSame('Acacia Honey', $product->tr('name', 'en'));
    }

    public function test_falls_back_to_the_english_text_when_the_translation_is_missing_or_blank(): void
    {
        $product = Product::factory()->create([
            'name' => 'Acacia Honey',
            'short_description' => 'Light and clear.',
            'translations' => ['sw' => ['name' => '']],
        ]);

        $this->assertSame('Acacia Honey', $product->tr('name', 'sw'));
        $this->assertSame('Light and clear.', $product->tr('short_description', 'sw'));
    }

    public function test_setting_translations_drops_blank_fields_and_keeps_other_languages(): void
    {
        $product = Product::factory()->create(['translations' => ['fr' => ['name' => 'Miel d’acacia']]]);

        $product->setTranslations('sw', ['name' => 'Asali ya Mikakaya', 'short_description' => ''])->save();

        $this->assertSame([
            'fr' => ['name' => 'Miel d’acacia'],
            'sw' => ['name' => 'Asali ya Mikakaya'],
        ], $product->fresh()->translations);
    }

    public function test_clearing_every_field_removes_the_language(): void
    {
        $product = Product::factory()->create(['translations' => ['sw' => ['name' => 'Asali ya Mikakaya']]]);

        $product->setTranslations('sw', ['name' => ''])->save();

        $this->assertNull($product->fresh()->translations);
    }
}
