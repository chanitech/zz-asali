<?php

namespace Tests\Feature\Livewire;

use App\Livewire\SearchBox;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SearchBoxTest extends TestCase
{
    use RefreshDatabase;

    public function test_suggests_nothing_until_two_characters_are_typed(): void
    {
        Product::factory()->withVariant()->create(['name' => 'Acacia Honey']);

        $component = Livewire::test(SearchBox::class)->set('query', 'a');

        $this->assertCount(0, $component->instance()->suggestions);
        $component->assertDontSee('Acacia Honey')->assertDontSee('No matches');
    }

    public function test_suggests_matching_products_with_their_starting_price(): void
    {
        Product::factory()->withVariant(price: 9500)->create(['name' => 'Acacia Honey']);
        Product::factory()->withVariant()->create(['name' => 'Baobab Honey']);

        Livewire::test(SearchBox::class)
            ->set('query', 'acac')
            ->assertSee('Acacia Honey')
            ->assertSee('TSh 9,500')
            ->assertDontSee('Baobab Honey');
    }

    public function test_never_suggests_products_shoppers_cannot_see(): void
    {
        Product::factory()->inactive()->withVariant()->create(['name' => 'Acacia Draft']);
        Product::factory()->for(Category::factory()->inactive())->withVariant()->create(['name' => 'Acacia Hidden']);
        Product::factory()->wholesaleOnly()->withVariant()->create(['name' => 'Acacia Drum']);

        Livewire::test(SearchBox::class)
            ->set('query', 'acacia')
            ->assertDontSee('Acacia Draft')
            ->assertDontSee('Acacia Hidden')
            ->assertDontSee('Acacia Drum')
            ->assertSee('No matches');
    }

    public function test_wholesale_accounts_are_offered_wholesale_products(): void
    {
        Product::factory()->wholesaleOnly()->withVariant()->create(['name' => 'Acacia Drum']);

        Livewire::actingAs(User::factory()->wholesale()->create())
            ->test(SearchBox::class)
            ->set('query', 'acacia')
            ->assertSee('Acacia Drum');
    }

    public function test_offers_at_most_six_suggestions(): void
    {
        Product::factory()->count(8)->withVariant()->sequence(fn ($sequence) => ['name' => 'Acacia Batch '.$sequence->index])->create();

        $component = Livewire::test(SearchBox::class)->set('query', 'acacia');

        $this->assertCount(6, $component->instance()->suggestions);
    }

    public function test_escapes_what_the_shopper_typed(): void
    {
        Livewire::test(SearchBox::class)
            ->set('query', '<script>alert("q")</script>')
            ->assertDontSeeHtml('<script>alert("q")</script>')
            ->assertSeeHtml('&lt;script&gt;alert(');
    }
}
