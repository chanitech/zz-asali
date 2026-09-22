<?php

namespace App\Payments;

use App\Exceptions\InvalidWebhookException;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;

interface PaymentGateway
{
    public function key(): string;

    /** Whether this gateway may run here at all (the fake one never runs in production). */
    public function isAvailable(): bool;

    /**
     * Starts a payment for the order.
     *
     * @throws PaymentException
     */
    public function initiate(Order $order, Payment $payment): PaymentInitiation;

    /**
     * Authenticates a webhook and reads it. Must never return an event that was not verified.
     *
     * @throws InvalidWebhookException
     */
    public function parseWebhook(Request $request): GatewayEvent;

    /**
     * Asks the provider for the current state of a payment, or null when it cannot be asked.
     *
     * @throws PaymentException
     */
    public function verify(Payment $payment): ?GatewayEvent;
}
