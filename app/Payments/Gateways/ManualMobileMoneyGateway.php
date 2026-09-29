<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidWebhookException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Payments\GatewayEvent;
use App\Payments\PaymentGateway;
use App\Payments\PaymentInitiation;
use App\Support\Money;
use Illuminate\Http\Request;

/**
 * The shopper sends money to the shop's own till number and staff confirm it in the admin.
 * Works without a payment aggregator account.
 */
class ManualMobileMoneyGateway implements PaymentGateway
{
    private const DEFAULT_INSTRUCTIONS = 'Send {amount} by mobile money to the shop\'s till number, and use {reference} as the payment reference. We will confirm your order as soon as we see the payment.';

    public function key(): string
    {
        return 'manual';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        $instructions = strtr((string) (Setting::translated('payments.manual_instructions') ?: __(self::DEFAULT_INSTRUCTIONS)), [
            '{amount}' => Money::format($payment->amount, $payment->currency),
            '{reference}' => $payment->reference,
        ]);

        return new PaymentInitiation(instructions: $instructions);
    }

    public function parseWebhook(Request $request): GatewayEvent
    {
        throw new InvalidWebhookException('Manual payments have no webhooks.');
    }

    public function verify(Payment $payment): ?GatewayEvent
    {
        return null;
    }
}
