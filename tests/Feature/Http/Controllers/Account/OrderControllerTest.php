<?php

namespace Tests\Feature\Http\Controllers\Account;

use App\Enums\OrderStatus;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class OrderControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_lists_the_signed_in_customers_orders_paginated(): void
    {
        $user = User::factory()->create();
        $this->placedOrder(user: $user);
        $stranger = $this->placedOrder(user: User::factory()->create());

        $response = $this->actingAs($user)->get(route('account.orders.index'))->assertOk();

        $response->assertSee(route('account.orders.show', $user->orders()->sole()), false);
        $response->assertDontSee(route('account.orders.show', $stranger), false);
    }

    public function test_shows_an_order_with_its_items_and_timeline(): void
    {
        $user = User::factory()->create();
        $order = $this->placedOrder([[$this->variant(product: ['name' => 'Forest Honey']), 1]], user: $user);

        $this->actingAs($user)->get(route('account.orders.show', $order))
            ->assertOk()
            ->assertSeeText($order->number)
            ->assertSeeText('Forest Honey')
            ->assertSeeText('Pending');
    }

    public function test_another_customer_gets_a_404_not_a_403(): void
    {
        $owner = User::factory()->create();
        $stranger = User::factory()->create();
        $order = $this->placedOrder(user: $owner);

        $this->actingAs($stranger)->get(route('account.orders.show', $order))->assertNotFound();
    }

    public function test_a_guest_cannot_view_someone_elses_order_here(): void
    {
        $order = $this->placedOrder();

        $this->get(route('account.orders.show', $order))->assertRedirect(route('login'));
    }

    public function test_offers_a_review_link_only_after_delivery_and_only_once(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Forest Honey']);
        $variant = ProductVariant::factory()->for($product)->priced(10000, 10)->create();
        $order = $this->placedOrder([[$variant, 1]], user: $user);

        $pending = $this->actingAs($user)->get(route('account.orders.show', $order));
        $pending->assertDontSee('Write a review');

        $order->update(['status' => OrderStatus::Delivered]);
        $delivered = $this->actingAs($user)->get(route('account.orders.show', $order));
        $delivered->assertSee(route('products.reviews.create', $product), false);

        Review::factory()->for($product)->for($user)->create();
        $reviewed = $this->actingAs($user)->get(route('account.orders.show', $order));
        $reviewed->assertSeeText('Reviewed');
        $reviewed->assertDontSee(route('products.reviews.create', $product), false);
    }

    public function test_shows_the_cancel_button_only_while_it_is_allowed(): void
    {
        $user = User::factory()->create();
        $cancellable = $this->placedOrder(user: $user);
        $processing = $this->placedOrder(user: $user);
        $processing->update(['status' => OrderStatus::Processing]);

        $this->actingAs($user)->get(route('account.orders.show', $cancellable))->assertSee(route('account.orders.cancellation.store', $cancellable), false);
        $this->actingAs($user)->get(route('account.orders.show', $processing))->assertDontSee(route('account.orders.cancellation.store', $processing), false);
    }
}
