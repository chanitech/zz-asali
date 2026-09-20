<?php

namespace Tests\Feature\Models;

use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\TestCase;

/**
 * InnoDB FULLTEXT indexes only see committed rows, so these tests truncate
 * between runs instead of wrapping each one in a rolled-back transaction.
 */
class ProductTest extends TestCase
{
    use DatabaseTruncation;

    /**
     * DatabaseTruncation cleans up before each test, not after, so its committed
     * rows would otherwise leak into the transactional tests that run next.
     */
    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();

        parent::tearDown();
    }

    public function test_search_finds_products_by_words_in_the_description(): void
    {
        Product::factory()->create(['name' => 'Jar One', 'description' => 'Collected from baobab blossom near the coast.']);
        Product::factory()->create(['name' => 'Jar Two', 'description' => 'Collected from sunflower fields.']);

        $names = Product::search('baobab')->pluck('name')->all();

        $this->assertSame(['Jar One'], $names);
    }

    public function test_search_matches_the_start_of_a_word(): void
    {
        Product::factory()->create(['name' => 'Jar One', 'description' => 'Delicate blossom notes.']);
        Product::factory()->create(['name' => 'Jar Two', 'description' => 'Deep malty notes.']);

        $names = Product::search('blos')->pluck('name')->all();

        $this->assertSame(['Jar One'], $names);
    }

    public function test_search_finds_short_terms_in_the_name(): void
    {
        Product::factory()->create(['name' => 'Oat Soap', 'description' => 'Gentle.']);
        Product::factory()->create(['name' => 'Lip Balm', 'description' => 'Smooth.']);

        $this->assertSame(['Oat Soap'], Product::search('at')->pluck('name')->all());
    }

    public function test_relevance_ordering_puts_the_stronger_match_first(): void
    {
        Product::factory()->create(['name' => 'Weak Match', 'description' => 'A jar of honey, with a little acacia.']);
        Product::factory()->create(['name' => 'Acacia Honey', 'description' => 'Acacia honey from acacia trees. Pure acacia.']);

        $names = Product::search('acacia')->orderByRelevance('acacia')->pluck('name')->all();

        $this->assertSame(['Acacia Honey', 'Weak Match'], $names);
    }

    public function test_search_requires_every_word_and_ignores_operators_typed_by_shoppers(): void
    {
        Product::factory()->create(['name' => 'Acacia Honey', 'description' => 'Pale.']);
        Product::factory()->create(['name' => 'Baobab Honey', 'description' => 'Deep.']);

        // A leading "-" would exclude "acacia" in raw boolean mode; here it is just punctuation.
        $names = Product::search('-acacia (honey')->pluck('name')->all();

        $this->assertSame(['Acacia Honey'], $names);
    }
}
