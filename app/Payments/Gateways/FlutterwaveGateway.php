<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidWebhookException;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Payments\GatewayEvent;
use App\Payments\PaymentGateway;
use App\Payments\PaymentInitiation;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/**
 * Flutterwave "standard" hosted checkout: mobile money and cards on Flutterwave's own page.
 * A webhook is only a nudge: the real status is always read back from Flutterwave's API.
 */
class FlutterwaveGateway implements PaymentGateway
{
    public function key(): string
    {
        return 'flutterwave';
    }

    public function isAvailable(): bool
    {
        return filled(config('payments.flutterwave.secret_key'));
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        try {
            $response = $this->client()->post('/payments', [
                'tx_ref' => $payment->reference,
                'amount' => Money::toMajor($payment->amount, $payment->currency),
                'currency' => $payment->currency,
                'redirect_url' => route('orders.confirmation', $order).'?return=1',
                'payment_options' => $payment->method === PaymentMethod::Card
                    ? 'card'
                    : config('payments.flutterwave.mobile_money_option'),
                'customer' => [
                    'email' => $order->customer_email,
                    'name' => $order->customer_name,
                    'phonenumber' => $order->customer_phone,
                ],
                'customizations' => [
                    'title' => Setting::value('shop.name', config('app.name')),
                    'description' => 'Order '.$order->number,
                ],
                'meta' => ['order' => $order->number],
            ]);
        } catch (ConnectionException) {
            throw new PaymentException(__('We could not reach the payment provider. Please try again.'));
        }

        $link = $response->json('data.link');

        if (! $response->successful() || $response->json('status') !== 'success' || ! is_string($link)) {
            throw new PaymentException(__('The payment provider could not start your payment. Please try again.'));
        }

        return new PaymentInitiation(redirectUrl: $link);
    }

    public function parseWebhook(Request $request): GatewayEvent
    {
        $expected = (string) config('payments.flutterwave.secret_hash');
        $given = (string) $request->header('verif-hash');

        if ($expected === '' || ! hash_equals($expected, $given)) {
            throw new InvalidWebhookException('Bad signature.');
        }

        $reference = $request->input('data.tx_ref');

        if (! is_string($reference) || $reference === '') {
            throw new InvalidWebhookException('Missing transaction reference.');
        }

        try {
            return $this->fetch($reference);
        } catch (PaymentException $e) {
            throw new InvalidWebhookException($e->getMessage(), previous: $e);
        }
    }

    public function verify(Payment $payment): ?GatewayEvent
    {
        return $this->fetch($payment->reference);
    }

    /**
     * Reads the transaction from Flutterwave. Anything but "successful" or "failed" is still pending.
     *
     * @throws PaymentException
     */
    private function fetch(string $reference): GatewayEvent
    {
        try {
            $response = $this->client()->get('/transactions/verify_by_reference', ['tx_ref' => $reference]);
        } catch (ConnectionException) {
            throw new PaymentException(__('We could not reach the payment provider.'));
        }

        $data = $response->json('data');

        // Before the shopper has attempted to pay, Flutterwave knows nothing of the reference.
        if (! $response->successful() || ! is_array($data)) {
            return new GatewayEvent('flw-none-'.$reference, $reference, PaymentStatus::Pending, 0, '');
        }

        $status = match ($data['status'] ?? null) {
            'successful' => PaymentStatus::Paid,
            'failed' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        return new GatewayEvent(
            eventId: 'flw-'.($data['id'] ?? $reference).'-'.$status->value,
            reference: $reference,
            status: $status,
            amount: Money::toMinor($data['amount'] ?? 0, $currency ?: null),
            currency: $currency,
            providerReference: isset($data['id']) ? (string) $data['id'] : null,
            payload: $data,
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('payments.flutterwave.base_url'))
            ->withToken((string) config('payments.flutterwave.secret_key'))
            ->acceptJson()
            ->timeout(15);
    }
}
