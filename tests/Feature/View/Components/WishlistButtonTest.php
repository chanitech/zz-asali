<?php

namespace Tests\Feature\View\Components;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_gets_a_sign_in_link(): void
    {
        $product = Product::factory()->create(['name' => 'Forest Honey']);

        $this->blade('<x-wishlist-button :product="$product" />', ['product' => $product])
            ->assertSee(route('login'), false)
            ->assertDontSee('<form', false);
    }

    public function test_a_signed_in_shopper_gets_a_form_that_matches_the_active_state(): void
    {
        $this->actingAs(User::factory()->create());
        $product = Product::factory()->create(['name' => 'Forest Honey']);

        $this->blade('<x-wishlist-button :product="$product" :active="false" />', ['product' => $product])
            ->assertSee(route('wishlist.store', $product), false)
            ->assertSee('aria-pressed="false"', false);

        $this->blade('<x-wishlist-button :product="$product" :active="true" />', ['product' => $product])
            ->assertSee(route('wishlist.destroy', $product), false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('name="_method" value="DELETE"', false);
    }

    public function test_the_product_page_shows_the_active_state_for_a_saved_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant()->create(['name' => 'Forest Honey']);
        $user->wishlist()->attach($product);

        $this->actingAs($user)->get(route('products.show', $product))
            ->assertSee('aria-pressed="true"', false);
    }

    public function test_the_shop_grid_shows_the_active_state_for_a_saved_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant()->create(['name' => 'Forest Honey']);
        $user->wishlist()->attach($product);

        $this->actingAs($user)->get(route('shop.index'))
            ->assertSee('aria-pressed="true"', false);
    }
}
