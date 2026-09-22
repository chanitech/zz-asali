<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidWebhookException;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\GatewayEvent;
use App\Payments\PaymentGateway;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

/**
 * Nothing to do online: the courier collects the cash and staff record it on delivery.
 */
class CashOnDeliveryGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'cod';
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        return new PaymentInitiation;
    }

    public function parseWebhook(Request $request): GatewayEvent
    {
        throw new InvalidWebhookException('Cash on delivery has no webhooks.');
    }

    public function verify(Payment $payment): ?GatewayEvent
    {
        return null;
    }
}
