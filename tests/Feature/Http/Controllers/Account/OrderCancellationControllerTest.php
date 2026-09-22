<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class OrderCancellationControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_the_owner_can_cancel_their_pending_order(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 2]], user: $user);

        $this->actingAs($user)->post(route('account.orders.cancellation.store', $order))
            ->assertRedirect(route('account.orders.show', $order))
            ->assertSessionHas('status');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(10, $variant->fresh()->stock);
    }

    public function test_cannot_cancel_an_order_that_is_already_being_prepared(): void
    {
        $user = User::factory()->create();
        $order = $this->placedOrder(user: $user);
        $order->update(['status' => OrderStatus::Processing]);

        $this->actingAs($user)->post(route('account.orders.cancellation.store', $order))->assertForbidden();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_another_customer_cannot_cancel_it(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = $this->placedOrder(user: $owner);

        $this->actingAs($stranger)->post(route('account.orders.cancellation.store', $order))->assertNotFound();

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }
}
