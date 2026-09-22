<?php

namespace Tests\Feature\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Models\Order;
use App\Models\StockMovement;
use App\Notifications\OrderCancelled;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ExpireUnpaidOrdersTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_cancels_an_online_order_whose_payment_window_has_passed_and_frees_its_stock(): void
    {
        Notification::fake();
        $this->enableOnlinePayments();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 3]], method: PaymentMethod::MobileMoney);
        $this->travel(31)->minutes();

        $this->artisan('orders:expire-unpaid')->expectsOutput('Expired 1 unpaid order.')->assertSuccessful();

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(10, $variant->fresh()->stock);
        $this->assertSame(1, StockMovement::where('reason', StockReason::OrderExpired)->count());
        $this->assertSame('The payment window expired, so we released your items.', $order->statusHistory()->latest('id')->first()->note);
        Notification::assertSentTo($order, OrderCancelled::class);
    }

    public function test_leaves_orders_that_are_still_inside_their_window(): void
    {
        $this->enableOnlinePayments();
        $order = $this->placedOrder(method: PaymentMethod::MobileMoney);
        $this->travel(29)->minutes();

        $this->artisan('orders:expire-unpaid')->expectsOutput('Expired 0 unpaid orders.');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_never_expires_cash_on_delivery_orders(): void
    {
        $order = $this->placedOrder();
        $this->travel(5)->days();

        $this->artisan('orders:expire-unpaid')->expectsOutput('Expired 0 unpaid orders.');

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_leaves_paid_and_already_progressed_orders_alone(): void
    {
        $paid = Order::factory()->awaitingPayment()->expired()->create(['payment_status' => PaymentStatus::Paid, 'status' => OrderStatus::Pending]);
        $processing = Order::factory()->awaitingPayment()->expired()->create(['status' => OrderStatus::Processing]);
        $cancelled = Order::factory()->awaitingPayment()->expired()->create(['status' => OrderStatus::Cancelled]);

        $this->artisan('orders:expire-unpaid')->expectsOutput('Expired 0 unpaid orders.');

        $this->assertSame(OrderStatus::Pending, $paid->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $processing->fresh()->status);
        $this->assertSame(0, $cancelled->statusHistory()->count());
    }

    public function test_expires_several_orders_in_one_run(): void
    {
        Notification::fake();
        $this->enableOnlinePayments();
        $this->placedOrder(method: PaymentMethod::MobileMoney);
        $this->placedOrder(method: PaymentMethod::Card);
        $this->travel(31)->minutes();

        $this->artisan('orders:expire-unpaid')->expectsOutput('Expired 2 unpaid orders.');

        $this->assertSame(2, Order::where('status', OrderStatus::Cancelled)->count());
    }

    public function test_runs_every_minute_without_overlapping(): void
    {
        $event = collect($this->app->make(Schedule::class)->events())
            ->first(fn ($event) => str_contains($event->command, 'orders:expire-unpaid'));

        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
