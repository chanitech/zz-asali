<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Models\Cart;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ReorderControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_puts_the_order_back_in_the_cart_and_reports_what_was_added(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 2]], user: $user);

        $this->actingAs($user)->post(route('account.orders.reorder', $order))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Added 1 item to your cart.');

        $this->assertSame(2, Cart::where('user_id', $user->id)->sole()->items()->sole()->quantity);
    }

    public function test_another_customer_cannot_reorder_it(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = $this->placedOrder(user: $owner);

        $this->actingAs($stranger)->post(route('account.orders.reorder', $order))->assertNotFound();
    }
}
