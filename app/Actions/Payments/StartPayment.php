<?php

namespace App\Actions\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\GatewayManager;
use App\Payments\PaymentInitiation;
use Illuminate\Support\Facades\DB;

/**
 * Begins, or retries, an online payment. The provider is only called once the database work is done,
 * so a slow gateway never holds locks.
 */
class StartPayment
{
    public function __construct(private readonly GatewayManager $gateways) {}

    /**
     * Sends the payment to its provider and remembers what came back.
     *
     * @throws PaymentException when the provider could not start it; the payment is then marked failed
     */
    public function initiate(Payment $payment): PaymentInitiation
    {
        $order = $payment->order()->first();

        try {
            $initiation = $this->gateways->gateway($payment->gateway)->initiate($order, $payment);
        } catch (PaymentException $e) {
            $payment->update(['status' => PaymentStatus::Failed, 'failure_reason' => $e->getMessage()]);

            throw $e;
        }

        $payment->update([
            'provider_reference' => $initiation->providerReference ?? $payment->provider_reference,
            'payload' => array_filter([
                'redirect_url' => $initiation->redirectUrl,
                'instructions' => $initiation->instructions,
            ]),
        ]);

        return $initiation;
    }

    /**
     * A new payment attempt for an order that is still waiting to be paid.
     *
     * @throws PaymentException when the order can no longer be paid or the method is not offered
     */
    public function retry(Order $order, PaymentMethod $method): Payment
    {
        if (! $method->isPrepaid() || ! $this->gateways->isEnabled($method)) {
            throw new PaymentException(__('That payment method is not available.'));
        }

        return DB::transaction(function () use ($order, $method) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Pending || $order->isPaid()) {
                throw new PaymentException(__('This order can no longer be paid.'));
            }

            $expiry = $this->gateways->expiryFor($method);
            $order->update([
                'payment_method' => $method,
                'expires_at' => $order->expires_at && $expiry && $order->expires_at->gt($expiry) ? $order->expires_at : $expiry,
            ]);

            return $order->payments()->create([
                'gateway' => $this->gateways->gatewayFor($method)->key(),
                'method' => $method,
                'reference' => $order->number.'-'.($order->payments()->count() + 1),
                'status' => PaymentStatus::Pending,
                'amount' => $order->total,
                'currency' => $order->currency,
            ]);
        });
    }
}
