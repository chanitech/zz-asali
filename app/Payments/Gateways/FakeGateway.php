<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Exceptions\InvalidWebhookException;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\GatewayEvent;
use App\Payments\PaymentGateway;
use App\Payments\PaymentInitiation;
use Illuminate\Http\Request;

/**
 * A stand-in provider for local development and tests. It sends the shopper to a local page with
 * "pay" and "fail" buttons, and signs its webhooks with the app key. It never runs in production.
 */
class FakeGateway implements PaymentGateway
{
    public const SIGNATURE_HEADER = 'X-Fake-Signature';

    public function key(): string
    {
        return 'fake';
    }

    public function isAvailable(): bool
    {
        return ! app()->isProduction();
    }

    public static function sign(string $body): string
    {
        return hash_hmac('sha256', $body, (string) config('app.key'));
    }

    public function initiate(Order $order, Payment $payment): PaymentInitiation
    {
        return new PaymentInitiation(redirectUrl: route('payments.fake.show', $payment->reference));
    }

    public function parseWebhook(Request $request): GatewayEvent
    {
        $given = (string) $request->header(self::SIGNATURE_HEADER);

        if ($given === '' || ! hash_equals(self::sign($request->getContent()), $given)) {
            throw new InvalidWebhookException('Bad signature.');
        }

        $status = match ($request->input('status')) {
            'paid' => PaymentStatus::Paid,
            'failed' => PaymentStatus::Failed,
            default => PaymentStatus::Pending,
        };

        if (! is_string($request->input('id')) || ! is_string($request->input('reference'))) {
            throw new InvalidWebhookException('Missing fields.');
        }

        return new GatewayEvent(
            eventId: 'fake-'.$request->input('id'),
            reference: $request->input('reference'),
            status: $status,
            amount: (int) $request->input('amount'),
            currency: (string) $request->input('currency'),
            providerReference: 'fake-'.$request->input('id'),
            payload: $request->all(),
        );
    }

    public function verify(Payment $payment): ?GatewayEvent
    {
        return null;
    }
}
