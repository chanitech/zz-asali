<?php

namespace Tests\Feature\Actions\Orders;

use App\Actions\Orders\Reorder;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ReorderTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function reorder(User $user, Order $order): array
    {
        $this->actingAs($user);
        $this->app->forgetScopedInstances();

        return $this->app->make(Reorder::class)->handle($order);
    }

    public function test_puts_the_available_items_back_in_the_cart(): void
    {
        $user = User::factory()->create();
        $honey = $this->variant(stock: 20);
        $soap = $this->variant(stock: 20);
        $order = $this->placedOrder([[$honey, 2], [$soap, 1]], user: $user);

        $result = $this->reorder($user, $order);

        $this->assertSame(['added' => 2, 'skipped' => []], $result);
        $this->assertSame([$honey->id => 2, $soap->id => 1], Cart::where('user_id', $user->id)->sole()->items()->orderBy('id')->pluck('quantity', 'product_variant_id')->all());
    }

    public function test_skips_and_names_what_can_no_longer_be_bought(): void
    {
        $user = User::factory()->create();
        $available = $this->variant(stock: 20);
        $soldOut = $this->variant(stock: 5, product: ['name' => 'Sold Out Honey']);
        $inactive = $this->variant(stock: 5, product: ['name' => 'Retired Honey']);
        $order = $this->placedOrder([[$available, 1], [$soldOut, 5], [$inactive, 1]], user: $user);
        $inactive->product->update(['is_active' => false]);

        $result = $this->reorder($user, $order);

        $this->assertSame(1, $result['added']);
        $this->assertCount(2, $result['skipped']);
        $this->assertStringContainsString('Sold Out Honey', $result['skipped'][0]);
        $this->assertStringContainsString('Retired Honey', $result['skipped'][1]);
    }

    public function test_orders_no_more_than_is_in_stock_now(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 6]], user: $user);
        $variant->update(['stock' => 4]);

        $this->reorder($user, $order);

        $this->assertSame(4, Cart::where('user_id', $user->id)->sole()->items()->sole()->quantity);
    }

    public function test_skips_items_whose_variant_was_deleted(): void
    {
        $user = User::factory()->create();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 1]], user: $user);
        $variant->forceDelete();

        $result = $this->reorder($user, $order);

        $this->assertSame(0, $result['added']);
        $this->assertCount(1, $result['skipped']);
    }
}
