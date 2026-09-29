<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_orders_get_a_readable_unique_number_and_a_public_token(): void
    {
        $a = Order::factory()->create();
        $b = Order::factory()->create();

        $prefix = config('shop.order_number_prefix');

        $this->assertMatchesRegularExpression("/^{$prefix}-\d{4}-\d{6}$/", $a->number);
        $this->assertNotSame($a->number, $b->number);
        $this->assertSame(sprintf('%s-%s-%06d', $prefix, now()->year, $a->id), $a->number);
        $this->assertGreaterThanOrEqual(40, strlen($a->public_token));
        $this->assertNotSame($a->public_token, $b->public_token);
    }

    public function test_a_new_order_starts_pending_and_unpaid(): void
    {
        $order = Order::factory()->create();

        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertFalse($order->isPaid());
    }

    public function test_order_lines_snapshot_the_catalogue_and_survive_its_deletion(): void
    {
        $variant = ProductVariant::factory()->priced(12000)->create();

        $order = Order::factory()->withItems(1, quantity: 3)->create();
        $item = $order->items()->first();

        $this->assertSame(36000, $order->fresh()->subtotal);
        $this->assertSame(36000, $order->fresh()->total);
        $this->assertSame($variant->product->name, $item->product_name);

        $variant->product->forceDelete();

        $this->assertNull($item->fresh()->product_id);
        $this->assertSame($variant->product->name, $item->fresh()->product_name);
        $this->assertSame(12000, $item->fresh()->unit_price);
    }

    public function test_orders_resolve_by_number_in_routes(): void
    {
        $this->assertSame('number', (new Order)->getRouteKeyName());
    }

    public function test_guest_orders_have_no_user(): void
    {
        $order = Order::factory()->guest()->create();

        $this->assertNull($order->user_id);
        $this->assertNotEmpty($order->customer_email);
    }
}
