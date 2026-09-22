<?php

namespace App\Actions\Payments;

use App\Exceptions\PaymentException;
use App\Models\Payment;
use App\Payments\GatewayManager;

/**
 * Asks the provider what happened to a payment, for shoppers coming back before the webhook has landed.
 */
class SyncPayment
{
    public function __construct(
        private readonly GatewayManager $gateways,
        private readonly ProcessGatewayEvent $events,
    ) {}

    public function handle(Payment $payment): void
    {
        try {
            $event = $this->gateways->gateway($payment->gateway)->verify($payment);
        } catch (PaymentException) {
            return;
        }

        if ($event !== null) {
            $this->events->handle($payment->gateway, $event);
        }
    }
}
