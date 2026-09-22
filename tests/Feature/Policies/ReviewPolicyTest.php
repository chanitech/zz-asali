<?php

namespace Tests\Feature\Policies;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ReviewPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_who_received_the_product_may_review_it(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        Order::factory()->for($user)->withItems()->status(OrderStatus::Delivered)->create()
            ->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'variant_label' => 'x', 'sku' => 'x', 'unit_price' => 1, 'quantity' => 1, 'line_total' => 1]);

        $this->assertTrue($user->can('create', [Review::class, $product]));
    }

    public function test_a_customer_who_never_bought_it_cannot_review_it(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();

        $response = Gate::forUser($user)->inspect('create', [Review::class, $product]);

        $this->assertFalse($response->allowed());
        $this->assertSame('You can review a product once you have received it.', $response->message());
    }

    public function test_an_order_that_has_not_arrived_yet_does_not_qualify(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        $order = Order::factory()->for($user)->status(OrderStatus::Processing)->create();
        $order->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'variant_label' => 'x', 'sku' => 'x', 'unit_price' => 1, 'quantity' => 1, 'line_total' => 1]);

        $this->assertFalse($user->can('create', [Review::class, $product]));
    }

    public function test_cannot_review_the_same_product_twice(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        Review::factory()->for($product)->for($user)->create();

        $response = Gate::forUser($user)->inspect('create', [Review::class, $product]);

        $this->assertFalse($response->allowed());
        $this->assertSame('You have already reviewed this product.', $response->message());
    }

    public function test_a_rejected_review_still_counts_as_already_reviewed(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create();
        Review::factory()->for($product)->for($user)->create()->moderate(ReviewStatus::Rejected);

        $this->assertFalse($user->can('create', [Review::class, $product]));
    }
}
