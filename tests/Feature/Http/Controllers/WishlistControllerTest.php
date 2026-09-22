<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WishlistControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adds_a_product_and_confirms_it(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant()->create(['name' => 'Forest Honey']);

        $this->actingAs($user)->from('/')->post(route('wishlist.store', $product))
            ->assertRedirect('/')
            ->assertSessionHas('status', 'Forest Honey was added to your wishlist.');

        $this->assertTrue($user->wishlist()->where('products.id', $product->id)->exists());
    }

    public function test_adding_twice_does_not_duplicate(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant()->create();

        $this->actingAs($user)->post(route('wishlist.store', $product));
        $this->actingAs($user)->post(route('wishlist.store', $product));

        $this->assertSame(1, $user->wishlist()->count());
    }

    public function test_cannot_wishlist_a_product_that_is_switched_off(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->inactive()->withVariant()->create();

        $this->actingAs($user)->post(route('wishlist.store', $product))->assertNotFound();

        $this->assertSame(0, $user->wishlist()->count());
    }

    public function test_cannot_wishlist_a_product_in_a_switched_off_category(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->for(Category::factory()->inactive())->withVariant()->create();

        $this->actingAs($user)->post(route('wishlist.store', $product))->assertNotFound();
    }

    public function test_removes_a_product(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->withVariant()->create(['name' => 'Forest Honey']);
        $user->wishlist()->attach($product);

        $this->actingAs($user)->delete(route('wishlist.destroy', $product))
            ->assertSessionHas('status', 'Forest Honey was removed from your wishlist.');

        $this->assertSame(0, $user->wishlist()->count());
    }

    public function test_lists_only_the_customers_own_saved_products(): void
    {
        $user = User::factory()->create();
        $mine = Product::factory()->withVariant()->create(['name' => 'Mine']);
        $theirs = Product::factory()->withVariant()->create(['name' => 'Not Mine']);
        $user->wishlist()->attach($mine);
        User::factory()->create()->wishlist()->attach($theirs);

        $response = $this->actingAs($user)->get(route('account.wishlist.index'))->assertOk();

        $response->assertSeeText('Mine');
        $response->assertDontSeeText('Not Mine');
    }

    public function test_guests_are_sent_to_log_in(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->post(route('wishlist.store', $product))->assertRedirect(route('login'));
        $this->get(route('account.wishlist.index'))->assertRedirect(route('login'));
    }
}
