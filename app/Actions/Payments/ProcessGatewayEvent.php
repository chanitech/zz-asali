<?php

namespace App\Actions\Payments;

use App\Enums\GatewayOutcome;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Notifications\PaymentFailed;
use App\Payments\GatewayEvent;
use Illuminate\Support\Facades\DB;

/**
 * Applies an authenticated provider notification exactly once. A replay, or two deliveries racing,
 * cannot pay an order twice; a payment for the wrong amount is never accepted.
 */
class ProcessGatewayEvent
{
    public function __construct(private readonly MarkPaymentPaid $paid) {}

    public function handle(string $gateway, GatewayEvent $event): GatewayOutcome
    {
        // Atomic: exactly one delivery inserts the row; the rest find it already there.
        WebhookEvent::query()->insertOrIgnore([
            'gateway' => $gateway,
            'event_id' => $event->eventId,
            'payload' => json_encode($event->payload),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::transaction(function () use ($gateway, $event) {
            $record = WebhookEvent::query()->where('gateway', $gateway)->where('event_id', $event->eventId)->lockForUpdate()->firstOrFail();

            // Only a finished run counts as handled; a crash mid-way leaves the row open for the retry.
            if ($record->processed_at !== null) {
                return GatewayOutcome::Duplicate;
            }

            $outcome = $this->apply($gateway, $event);
            $record->update(['processed_at' => now()]);

            return $outcome;
        });
    }

    private function apply(string $gateway, GatewayEvent $event): GatewayOutcome
    {
        if (! $event->isFinal()) {
            return GatewayOutcome::Ignored;
        }

        $payment = Payment::query()->where('gateway', $gateway)->where('reference', $event->reference)->first();

        if ($payment === null) {
            return GatewayOutcome::Ignored;
        }

        if ($event->status === PaymentStatus::Paid) {
            if ($event->amount !== $payment->amount || strtoupper($event->currency) !== strtoupper($payment->currency)) {
                $payment->update(['failure_reason' => "Provider reported {$event->amount} {$event->currency}, expected {$payment->amount} {$payment->currency}."]);

                return GatewayOutcome::Mismatch;
            }

            $this->paid->handle($payment, $event->providerReference);

            return GatewayOutcome::Processed;
        }

        $this->fail($payment);

        return GatewayOutcome::Processed;
    }

    private function fail(Payment $payment): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => 'The payment was declined or cancelled.']);

        $order = $payment->order()->first();

        if ($order->status === OrderStatus::Pending && ! $order->isPaid()) {
            $order->notify(new PaymentFailed($order));
        }
    }
}
