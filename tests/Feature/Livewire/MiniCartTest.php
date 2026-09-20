<?php

namespace Tests\Feature\Livewire;

use App\Livewire\MiniCart;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class MiniCartTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_shows_how_many_units_are_in_the_cart(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 2], [$this->variant(), 1]]);

        Livewire::actingAs($user)->test(MiniCart::class)
            ->assertSee('Cart, 3 items')
            ->assertSeeHtml('>3</span>');
    }

    public function test_shows_no_badge_for_an_empty_cart(): void
    {
        Livewire::test(MiniCart::class)
            ->assertSee('Cart, 0 items')
            ->assertDontSeeHtml('bg-honey-500 px-1');
    }

    public function test_recognises_a_guest_by_the_cookie(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(), 4]]);

        Livewire::withCookie(CartService::COOKIE, $cart->token)->test(MiniCart::class)
            ->assertSee('Cart, 4 items');
    }

    public function test_loads_the_lines_only_once_the_drawer_is_opened(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(price: 30000, product: ['name' => 'Forest Honey']), 2]]);

        Livewire::actingAs($user)->test(MiniCart::class)
            ->assertDontSee('Forest Honey')
            ->call('load')
            ->assertSee('Forest Honey')
            ->assertSee('TSh 60,000');
    }

    public function test_shows_an_empty_state_with_a_way_back_to_the_shop(): void
    {
        Livewire::test(MiniCart::class)
            ->call('load')
            ->assertSee('Your cart is empty')
            ->assertSee('Start shopping');
    }

    public function test_changing_a_quantity_updates_the_cart_and_tells_the_rest_of_the_page(): void
    {
        $user = User::factory()->create();
        $item = $this->cartFor($user, [[$this->variant(stock: 10), 1]])->items()->first();

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->call('setQuantity', $item->id, 3)
            ->assertDispatched('cart-updated');

        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_tells_the_shopper_when_a_quantity_was_limited_by_stock(): void
    {
        $user = User::factory()->create();
        $item = $this->cartFor($user, [[$this->variant(stock: 3), 1]])->items()->first();

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->call('setQuantity', $item->id, 9)
            ->assertSee('Only 3 left in stock.');

        $this->assertSame(3, $item->fresh()->quantity);
    }

    public function test_removing_a_line_updates_the_cart_and_the_count(): void
    {
        $user = User::factory()->create();
        $cart = $this->cartFor($user, [[$this->variant(), 1], [$this->variant(product: ['name' => 'Second Honey']), 1]]);
        $first = $cart->items()->orderBy('id')->first();

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->call('remove', $first->id)
            ->assertDispatched('cart-updated')
            ->assertSee('Cart, 1 item')
            ->assertSee('Second Honey');

        $this->assertModelMissing($first);
    }

    public function test_cannot_change_a_line_that_belongs_to_another_cart(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 1]]);
        $foreign = $this->cartFor(User::factory()->create(), [[$this->variant(), 2]])->items()->first();

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->call('setQuantity', $foreign->id, 50)
            ->call('remove', $foreign->id);

        $this->assertModelExists($foreign);
        $this->assertSame(2, $foreign->fresh()->quantity);
    }

    public function test_shows_the_discount_and_offers_checkout(): void
    {
        $user = User::factory()->create();
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);
        $this->cartFor($user, [[$this->variant(price: 20000), 1]], $coupon);

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->assertSee('Discount (WELCOME10)')
            ->assertSee('TSh 2,000')
            ->assertSee('Checkout')
            ->assertSee('View cart');
    }

    public function test_a_line_that_cannot_be_bought_is_flagged_and_checkout_is_disabled(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 5);
        $this->cartFor($user, [[$variant, 4]]);
        $variant->update(['stock' => 2]);

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->assertSee('Only 2 left')
            ->assertSeeHtml('disabled="disabled"');
    }

    public function test_a_cart_updated_event_clears_any_old_notice(): void
    {
        $user = User::factory()->create();
        $item = $this->cartFor($user, [[$this->variant(stock: 3), 1]])->items()->first();

        Livewire::actingAs($user)->test(MiniCart::class)
            ->call('load')
            ->call('setQuantity', $item->id, 9)
            ->assertSee('Only 3 left in stock.')
            ->dispatch('cart-updated')
            ->assertDontSee('Only 3 left in stock.');
    }
}
