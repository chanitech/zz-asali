<?php

namespace App\Actions\Orders;

use App\Actions\Payments\MarkPaymentPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\OrderCancelled;
use App\Notifications\OrderDelivered;
use App\Notifications\OrderRefunded;
use App\Notifications\OrderShipped;
use App\Services\Orders\SalesLedger;
use Illuminate\Support\Facades\DB;

/**
 * Moves an order along its lifecycle. It is the only place order status changes, so the history,
 * timestamps, stock, coupon and customer messages always follow.
 */
class TransitionOrder
{
    /** Statuses after which the goods have left the building: cancelling or refunding no longer restocks. */
    private const DISPATCHED = [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed];

    public function __construct(private readonly SalesLedger $sales) {}

    /**
     * @param  StockReason|null  $stockReason  why stock came back, when the move restocks (defaults to the status)
     *
     * @throws InvalidOrderTransition
     */
    public function handle(Order $order, OrderStatus $to, ?User $actor = null, ?string $note = null, ?StockReason $stockReason = null): Order
    {
        $order = DB::transaction(function () use ($order, $to, $actor, $note, $stockReason) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if (! $from->canTransitionTo($to)) {
                throw new InvalidOrderTransition("An order that is {$from->value} cannot become {$to->value}.");
            }

            if ($to === OrderStatus::Paid && ! $order->isPaid()) {
                throw new InvalidOrderTransition('Record the payment before marking the order paid.');
            }

            $wasPaid = $order->isPaid();

            $order->forceFill(['status' => $to] + $this->timestampFor($to))->save();

            $order->statusHistory()->create([
                'from_status' => $from,
                'to_status' => $to,
                'note' => $note,
                'user_id' => $actor?->id,
            ]);

            if ($to->releasesStock()) {
                $this->release($order, $from, $to, $wasPaid, $stockReason);
            }

            if ($to === OrderStatus::Delivered && $order->payment_method === PaymentMethod::CashOnDelivery && ! $wasPaid) {
                $this->collectCash($order, $actor);
            }

            return $order;
        });

        $this->announce($order, $to, $note);

        return $order->fresh();
    }

    /**
     * @return array<string, mixed>
     */
    private function timestampFor(OrderStatus $to): array
    {
        return match ($to) {
            OrderStatus::Shipped => ['shipped_at' => now()],
            OrderStatus::Delivered => ['delivered_at' => now()],
            OrderStatus::Cancelled => ['cancelled_at' => now(), 'expires_at' => null],
            default => [],
        };
    }

    private function release(Order $order, OrderStatus $from, OrderStatus $to, bool $wasPaid, ?StockReason $stockReason): void
    {
        if (! in_array($from, self::DISPATCHED, true)) {
            $this->restock($order, $stockReason ?? ($to === OrderStatus::Cancelled ? StockReason::OrderCancelled : StockReason::OrderRefunded));
        }

        if ($wasPaid) {
            $this->sales->reverse($order);
        }

        if ($to === OrderStatus::Cancelled) {
            if ($order->coupon_id !== null) {
                Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            }

            $order->payments()->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'Order cancelled']);
        }

        if ($to === OrderStatus::Refunded) {
            $order->payments()->where('status', PaymentStatus::Paid)->update(['status' => PaymentStatus::Refunded]);
            $order->update(['payment_status' => PaymentStatus::Refunded]);
        }
    }

    private function restock(Order $order, StockReason $reason): void
    {
        foreach ($order->items()->orderBy('product_variant_id')->get() as $item) {
            $variant = $item->product_variant_id
                ? ProductVariant::query()->withTrashed()->lockForUpdate()->find($item->product_variant_id)
                : null;

            if ($variant === null) {
                continue;
            }

            $variant->increment('stock', $item->quantity);

            StockMovement::query()->create([
                'product_variant_id' => $variant->id,
                'quantity_change' => $item->quantity,
                'stock_after' => $variant->stock,
                'reason' => $reason,
                'reference_type' => $order->getMorphClass(),
                'reference_id' => $order->id,
            ]);
        }
    }

    /** Cash on delivery is paid at the door: delivering the order is when the money is in. */
    private function collectCash(Order $order, ?User $actor): void
    {
        $payment = $order->payments()->where('status', PaymentStatus::Pending)->latest('id')->first();

        if ($payment !== null) {
            app(MarkPaymentPaid::class)->handle($payment, actor: $actor, note: 'Cash collected on delivery');
        }
    }

    private function announce(Order $order, OrderStatus $to, ?string $note): void
    {
        match ($to) {
            OrderStatus::Shipped => $order->notify(new OrderShipped($order)),
            OrderStatus::Delivered => $order->notify(new OrderDelivered($order)),
            OrderStatus::Cancelled => $order->notify(new OrderCancelled($order, $note)),
            OrderStatus::Refunded => $order->notify(new OrderRefunded($order)),
            default => null,
        };
    }
}
