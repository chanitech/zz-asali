<?php

namespace Tests\Feature\Actions\Orders;

use App\Actions\Orders\TransitionOrder;
use App\Actions\Payments\MarkPaymentPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\OrderCancelled;
use App\Notifications\OrderDelivered;
use App\Notifications\OrderRefunded;
use App\Notifications\OrderShipped;
use App\Notifications\PaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class TransitionOrderTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function move(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null, ?StockReason $reason = null): Order
    {
        return $this->app->make(TransitionOrder::class)->handle($order, $to, $actor, $note, $reason);
    }

    /** A paid, online order: the customer has paid, nothing has moved yet. */
    private function paidOrder(int $quantity = 2): Order
    {
        $this->enableOnlinePayments();
        $order = $this->placedOrder([[$this->variant(price: 30000, stock: 10), $quantity]], method: PaymentMethod::MobileMoney);
        $this->app->make(MarkPaymentPaid::class)->handle($order->payments()->sole());

        return $order->fresh();
    }

    public function test_walks_a_cash_on_delivery_order_from_placement_to_completion(): void
    {
        Notification::fake();
        $staff = User::factory()->create();
        $order = $this->placedOrder();

        foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed] as $step) {
            $order = $this->move($order, $step, $staff);
        }

        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertNotNull($order->shipped_at);
        $this->assertNotNull($order->delivered_at);

        $history = $order->statusHistory()->reorder('id')->get();
        // Delivery appears twice: the move itself, then the note that the cash was collected.
        $this->assertSame(
            [OrderStatus::Pending, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Delivered, OrderStatus::Completed],
            $history->pluck('to_status')->all(),
        );
        $this->assertSame([null, $staff->id, $staff->id, $staff->id, $staff->id, $staff->id], $history->pluck('user_id')->all());
        $this->assertSame(OrderStatus::Pending, $history[1]->from_status);
    }

    public function test_tells_the_customer_when_the_order_ships_and_arrives(): void
    {
        Notification::fake();
        $order = $this->placedOrder();

        $order = $this->move($order, OrderStatus::Processing);
        Notification::assertNotSentTo($order, OrderShipped::class);

        $order = $this->move($order, OrderStatus::Shipped);
        Notification::assertSentTo($order, OrderShipped::class);

        $order = $this->move($order, OrderStatus::Delivered);
        Notification::assertSentTo($order, OrderDelivered::class);
    }

    public function test_delivering_a_cash_on_delivery_order_records_the_cash_as_collected(): void
    {
        Notification::fake();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 2]]);
        $units = $variant->product->units_sold;

        foreach ([OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered] as $step) {
            $order = $this->move($order, $step);
        }

        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(PaymentStatus::Paid, $order->payments()->sole()->status);
        $this->assertSame('Cash collected on delivery', $order->statusHistory()->latest('id')->first()->note);
        $this->assertSame($units + 2, $variant->product->fresh()->units_sold);
        Notification::assertNotSentTo($order, PaymentReceived::class);
    }

    public static function impossibleMoves(): array
    {
        return [
            'pending to shipped' => [OrderStatus::Pending, OrderStatus::Shipped],
            'pending to delivered' => [OrderStatus::Pending, OrderStatus::Delivered],
            'shipped back to processing' => [OrderStatus::Shipped, OrderStatus::Processing],
            'shipped to cancelled' => [OrderStatus::Shipped, OrderStatus::Cancelled],
            'completed back to pending' => [OrderStatus::Completed, OrderStatus::Pending],
            'cancelled is final' => [OrderStatus::Cancelled, OrderStatus::Processing],
            'refunded is final' => [OrderStatus::Refunded, OrderStatus::Completed],
        ];
    }

    #[DataProvider('impossibleMoves')]
    public function test_refuses_a_move_the_lifecycle_does_not_allow_and_changes_nothing(OrderStatus $from, OrderStatus $to): void
    {
        Notification::fake();
        $order = $this->placedOrder();
        $order->update(['status' => $from]);
        $historyBefore = $order->statusHistory()->count();

        try {
            $this->move($order, $to);
            $this->fail('Expected an InvalidOrderTransition.');
        } catch (InvalidOrderTransition $e) {
            $this->assertSame("An order that is {$from->value} cannot become {$to->value}.", $e->getMessage());
        }

        $this->assertSame($from, $order->fresh()->status);
        $this->assertSame($historyBefore, $order->statusHistory()->count());
        Notification::assertNotSentTo($order, OrderShipped::class);
    }

    public function test_an_order_cannot_be_marked_paid_until_a_payment_is_recorded(): void
    {
        $order = $this->placedOrder();

        $this->expectException(InvalidOrderTransition::class);
        $this->expectExceptionMessage('Record the payment before marking the order paid.');

        $this->move($order, OrderStatus::Paid);
    }

    public function test_moving_to_the_current_status_does_nothing(): void
    {
        $order = $this->placedOrder();

        $this->move($order, OrderStatus::Pending);

        $this->assertSame(1, $order->statusHistory()->count());
    }

    public function test_cancelling_a_pending_order_puts_the_stock_back_and_says_why(): void
    {
        Notification::fake();
        $variant = $this->variant(stock: 10);
        $coupon = Coupon::factory()->create(['used_count' => 0]);
        $order = $this->placedOrder([[$variant, 3]], coupon: $coupon);
        $this->assertSame(7, $variant->fresh()->stock);
        $this->assertSame(1, $coupon->fresh()->used_count);

        $order = $this->move($order, OrderStatus::Cancelled, note: 'Customer changed their mind');

        $this->assertSame(10, $variant->fresh()->stock);
        $movement = StockMovement::where('reason', StockReason::OrderCancelled)->sole();
        $this->assertSame(3, $movement->quantity_change);
        $this->assertSame(10, $movement->stock_after);
        $this->assertTrue($movement->reference->is($order));
        $this->assertNotNull($order->cancelled_at);
        $this->assertNull($order->expires_at);
        $this->assertSame(0, $coupon->fresh()->used_count);
        $this->assertSame(PaymentStatus::Failed, $order->payments()->sole()->status);
        $this->assertSame('Order cancelled', $order->payments()->sole()->failure_reason);
        Notification::assertSentTo($order, OrderCancelled::class, fn (OrderCancelled $n) => $n->reason === 'Customer changed their mind');
    }

    public function test_an_expired_order_records_the_expiry_as_the_reason_for_restocking(): void
    {
        Notification::fake();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 2]]);

        $this->move($order, OrderStatus::Cancelled, reason: StockReason::OrderExpired);

        $this->assertSame(1, StockMovement::where('reason', StockReason::OrderExpired)->count());
        $this->assertSame(0, StockMovement::where('reason', StockReason::OrderCancelled)->count());
    }

    public function test_a_coupon_count_never_goes_below_zero(): void
    {
        $coupon = Coupon::factory()->create(['used_count' => 1]);
        $order = $this->placedOrder(coupon: $coupon);
        $coupon->update(['used_count' => 0]);

        $this->move($order, OrderStatus::Cancelled);

        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_cancelling_a_paid_order_reverses_the_sale_and_leaves_the_refund_to_staff(): void
    {
        Notification::fake();
        $order = $this->paidOrder(quantity: 2);
        $product = $order->items()->first()->product;
        $this->assertSame(2, $product->fresh()->units_sold);

        $order = $this->move($order, OrderStatus::Cancelled);

        $this->assertSame(0, $product->fresh()->units_sold);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        Notification::assertSentTo($order, OrderCancelled::class);
    }

    public function test_refunding_before_dispatch_restocks_and_marks_the_money_returned(): void
    {
        Notification::fake();
        $order = $this->paidOrder(quantity: 2);
        $variant = $order->items()->first()->variant;
        $stockBefore = $variant->fresh()->stock;
        $order = $this->move($order, OrderStatus::Processing);

        $order = $this->move($order, OrderStatus::Refunded);

        $this->assertSame($stockBefore + 2, $variant->fresh()->stock);
        $this->assertSame(1, StockMovement::where('reason', StockReason::OrderRefunded)->count());
        $this->assertSame(PaymentStatus::Refunded, $order->payment_status);
        $this->assertSame(PaymentStatus::Refunded, $order->payments()->sole()->status);
        $this->assertSame(0, $order->items()->first()->product->units_sold);
        Notification::assertSentTo($order, OrderRefunded::class);
    }

    public function test_refunding_after_dispatch_does_not_restock_goods_that_have_left(): void
    {
        Notification::fake();
        $order = $this->paidOrder(quantity: 2);
        $variant = $order->items()->first()->variant;
        foreach ([OrderStatus::Processing, OrderStatus::Shipped] as $step) {
            $order = $this->move($order, $step);
        }
        $stockBefore = $variant->fresh()->stock;

        $this->move($order, OrderStatus::Refunded);

        $this->assertSame($stockBefore, $variant->fresh()->stock);
        $this->assertSame(0, StockMovement::where('reason', StockReason::OrderRefunded)->count());
    }

    public function test_reversing_a_sale_never_takes_the_sold_count_below_zero(): void
    {
        Notification::fake();
        $order = $this->paidOrder(quantity: 3);
        $order->items()->first()->product->update(['units_sold' => 1]);

        $this->move($order, OrderStatus::Cancelled);

        $this->assertSame(0, $order->items()->first()->product->fresh()->units_sold);
    }

    public function test_restocking_skips_products_that_have_been_deleted(): void
    {
        Notification::fake();
        $variant = $this->variant(stock: 10);
        $order = $this->placedOrder([[$variant, 2]]);
        $variant->forceDelete();

        $this->move($order, OrderStatus::Cancelled);

        // Deleting the variant took its stock history with it, so there is nothing to put back.
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertDatabaseCount('stock_movements', 0);
    }
}
