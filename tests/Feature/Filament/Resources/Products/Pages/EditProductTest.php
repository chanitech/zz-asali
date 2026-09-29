<?php

namespace Tests\Feature\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EditProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_saves_the_kiswahili_copy_shown_to_kiswahili_shoppers(): void
    {
        $this->seed(RoleSeeder::class);
        $product = Product::factory()->withVariant()->create(['name' => 'Acacia Honey']);
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['translations.sw.name' => 'Asali ya Mikakaya', 'translations.sw.short_description' => 'Nyepesi na angavu.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $product->refresh();
        $this->assertSame('Acacia Honey', $product->name);
        $this->assertSame('Asali ya Mikakaya', $product->tr('name', 'sw'));
        $this->assertSame('Nyepesi na angavu.', $product->tr('short_description', 'sw'));
    }
}
