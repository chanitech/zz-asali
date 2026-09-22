<?php

namespace App\Actions\Payments;

use App\Actions\Orders\TransitionOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\LatePaymentAlert;
use App\Notifications\PaymentReceived;
use App\Services\Orders\SalesLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Records that money arrived, whether a gateway said so, staff confirmed a mobile money transfer,
 * or the courier handed over the cash. Safe to call twice: the second call does nothing.
 */
class MarkPaymentPaid
{
    public function __construct(private readonly SalesLedger $sales) {}

    public function handle(Payment $payment, ?string $providerReference = null, ?User $actor = null, ?string $note = null): void
    {
        $outcome = DB::transaction(function () use ($payment, $providerReference, $actor, $note) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Paid) {
                return null;
            }

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            $payment->update([
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
                'provider_reference' => $providerReference ?? $payment->provider_reference,
                'failure_reason' => null,
            ]);

            // Any other attempt for this order is now moot.
            $order->payments()->whereKeyNot($payment->id)->where('status', PaymentStatus::Pending)
                ->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'Superseded by a successful payment']);

            $lapsed = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true);

            $order->update(['payment_status' => PaymentStatus::Paid, 'paid_at' => now(), 'expires_at' => null]);

            if ($lapsed) {
                $order->statusHistory()->create([
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'note' => 'Payment received after the order was '.$order->status->value.'. Refund or re-place it.',
                    'user_id' => $actor?->id,
                ]);

                return 'late';
            }

            $this->sales->record($order);

            if ($order->status === OrderStatus::Pending) {
                app(TransitionOrder::class)->handle($order, OrderStatus::Paid, $actor, $note ?? 'Payment received');
            } else {
                // Paid without a status change (cash collected at the door): still leave a trace.
                $order->statusHistory()->create([
                    'from_status' => $order->status,
                    'to_status' => $order->status,
                    'note' => $note ?? 'Payment recorded',
                    'user_id' => $actor?->id,
                ]);
            }

            return 'paid';
        });

        $order = $payment->order()->first();

        match ($outcome) {
            'paid' => $this->announce($order, $payment),
            'late' => Notification::route('mail', Setting::shopEmail())->notify(new LatePaymentAlert($order)),
            default => null,
        };
    }

    /** Cash collected at the door needs no "payment received" message. */
    private function announce(Order $order, Payment $payment): void
    {
        if ($payment->method?->isPrepaid()) {
            $order->notify(new PaymentReceived($order));
        }
    }
}
