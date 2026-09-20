<?php

namespace Tests\Feature\Livewire;

use App\Livewire\CartPage;
use App\Models\Coupon;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class CartPageTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_shows_an_empty_state_when_there_is_nothing_in_the_cart(): void
    {
        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSeeText('Your cart is empty')
            ->assertSeeText('Start shopping');
    }

    public function test_a_guest_sees_the_cart_their_cookie_points_to(): void
    {
        $cart = $this->cartFor(null, [[$this->variant(price: 30000, product: ['name' => 'Forest Honey']), 2]]);

        $this->withUnencryptedCookie(CartService::COOKIE, $cart->token)
            ->get(route('cart.index'))
            ->assertSeeText('Forest Honey')
            ->assertSeeText('TSh 60,000');
    }

    public function test_the_page_is_kept_out_of_search_engines(): void
    {
        $this->get(route('cart.index'))->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_lists_lines_with_prices_and_totals(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [
            [$this->variant(price: 30000, product: ['name' => 'Forest Honey']), 2],
            [$this->variant(price: 25000, product: ['name' => 'Acacia Honey']), 1],
        ]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('Forest Honey')
            ->assertSee('Acacia Honey')
            ->assertSee('Subtotal (3 items)')
            ->assertSee('TSh 85,000');
    }

    public function test_tells_the_shopper_when_the_cart_was_adjusted_to_the_shelf(): void
    {
        $user = User::factory()->create();
        $gone = $this->variant(stock: 4, product: ['name' => 'Gone Honey']);
        $this->cartFor($user, [[$gone, 1], [$this->variant(product: ['name' => 'Fine Honey']), 1]]);
        $gone->update(['stock' => 0]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('Gone Honey')
            ->assertSee('was removed from your cart')
            ->assertSee('Fine Honey');

        $this->assertDatabaseMissing('cart_items', ['product_variant_id' => $gone->id]);
    }

    public function test_changing_a_quantity_updates_the_totals(): void
    {
        $user = User::factory()->create();
        $item = $this->cartFor($user, [[$this->variant(price: 30000, stock: 10), 1]])->items()->first();

        Livewire::actingAs($user)->test(CartPage::class)
            ->call('setQuantity', $item->id, 3)
            ->assertDispatched('cart-updated')
            ->assertSee('TSh 90,000');
    }

    public function test_removing_the_last_line_shows_the_empty_state(): void
    {
        $user = User::factory()->create();
        $item = $this->cartFor($user, [[$this->variant(), 1]])->items()->first();

        Livewire::actingAs($user)->test(CartPage::class)
            ->call('remove', $item->id)
            ->assertSee('Your cart is empty');

        $this->assertModelMissing($item);
    }

    public function test_applies_a_discount_code_and_shows_the_saving(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(price: 20000), 2]]);
        Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);

        Livewire::actingAs($user)->test(CartPage::class)
            ->set('code', ' welcome10 ')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSet('code', '')
            ->assertSee('WELCOME10 applied')
            ->assertSee('TSh 4,000')
            ->assertSee('TSh 36,000');
    }

    public function test_shows_why_a_code_was_refused_and_keeps_what_was_typed(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(price: 10000), 1]]);
        Coupon::factory()->create(['code' => 'BIGSPEND', 'min_subtotal' => 50000]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->set('code', 'BIGSPEND')
            ->call('applyCoupon')
            ->assertHasErrors(['code'])
            ->assertSee('Spend at least TSh 50,000 to use that code.')
            ->assertSet('code', 'BIGSPEND');
    }

    public function test_an_unknown_code_is_refused(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->set('code', 'NOSUCHCODE')
            ->call('applyCoupon')
            ->assertSee("That code isn't valid.");
    }

    public function test_a_code_can_be_taken_off_again(): void
    {
        $user = User::factory()->create();
        $coupon = Coupon::factory()->percent(10)->create(['code' => 'WELCOME10']);
        $cart = $this->cartFor($user, [[$this->variant(price: 20000), 1]], $coupon);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('WELCOME10 applied')
            ->call('removeCoupon')
            ->assertDontSee('WELCOME10 applied');

        $this->assertNull($cart->fresh()->coupon_id);
    }

    public function test_explains_a_code_that_was_dropped_because_the_cart_no_longer_qualifies(): void
    {
        $user = User::factory()->create();
        $coupon = Coupon::factory()->create(['code' => 'WELCOME10', 'min_subtotal' => 50000]);
        $this->cartFor($user, [[$this->variant(price: 10000), 1]], $coupon);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('WELCOME10 was removed. Spend at least TSh 50,000 to use that code.');
    }

    public function test_shows_how_far_the_cart_is_from_free_delivery(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(price: 40000), 1]]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('Add TSh 60,000 more for free standard delivery in Dar es Salaam')
            ->assertSeeHtml('aria-valuenow="40"');
    }

    public function test_celebrates_once_free_delivery_is_reached(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(price: 60000), 2]]);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee("You've unlocked free standard delivery in Dar es Salaam", false)
            ->assertSeeHtml('aria-valuenow="100"');
    }

    public function test_free_delivery_progress_follows_the_discounted_subtotal(): void
    {
        $this->darZone();
        $user = User::factory()->create();
        $coupon = Coupon::factory()->fixed(30000)->create();
        $this->cartFor($user, [[$this->variant(price: 60000), 2]], $coupon);

        Livewire::actingAs($user)->test(CartPage::class)
            ->assertSee('Add TSh 10,000 more for free standard delivery');
    }

    public function test_hides_the_delivery_hint_when_no_method_is_ever_free(): void
    {
        $this->restZone();
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 1]]);

        Livewire::actingAs($user)->test(CartPage::class)->assertDontSee('free standard delivery');
    }

    public function test_offers_checkout_for_a_healthy_cart(): void
    {
        $user = User::factory()->create();
        $this->cartFor($user, [[$this->variant(), 1]]);

        $this->actingAs($user)->get(route('cart.index'))
            ->assertSee(route('checkout.create'), false);
    }
}
