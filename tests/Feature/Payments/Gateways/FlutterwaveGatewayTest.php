<?php

namespace Tests\Feature\Payments\Gateways;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidWebhookException;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Payments\Gateways\FlutterwaveGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FlutterwaveGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
            'payments.flutterwave.secret_hash' => 'my-secret-hash',
            'payments.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
        ]);
        Http::preventStrayRequests();
    }

    private function orderWithPayment(PaymentMethod $method = PaymentMethod::MobileMoney): array
    {
        $order = Order::factory()->awaitingPayment($method)->create([
            'customer_name' => 'Amina Juma', 'customer_email' => 'amina@example.com', 'customer_phone' => '255712345678',
            'subtotal' => 59000, 'total' => 59000, 'currency' => 'TZS',
        ]);
        $payment = Payment::factory()->forOrder($order, 'flutterwave')->create();

        return [$order, $payment];
    }

    private function webhook(array $body, string $hash = 'my-secret-hash'): Request
    {
        return Request::create('/webhooks/flutterwave', 'POST', $body, [], [], ['HTTP_VERIF_HASH' => $hash]);
    }

    public function test_starts_a_hosted_checkout_and_returns_its_link(): void
    {
        Setting::put('shop.name', 'Golden Hive');
        [$order, $payment] = $this->orderWithPayment();
        Http::fake(['api.flutterwave.test/v3/payments' => Http::response(['status' => 'success', 'data' => ['link' => 'https://checkout.flutterwave.test/pay/xyz']])]);

        $initiation = (new FlutterwaveGateway)->initiate($order, $payment);

        $this->assertSame('https://checkout.flutterwave.test/pay/xyz', $initiation->redirectUrl);
        Http::assertSent(function (HttpRequest $request) use ($order, $payment) {
            $body = $request->data();

            return $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST-abc')
                && $body['tx_ref'] === $payment->reference
                && $body['amount'] == 59000
                && $body['currency'] === 'TZS'
                && $body['redirect_url'] === route('orders.confirmation', $order).'?return=1'
                && $body['payment_options'] === 'mobilemoneytanzania'
                && $body['customer'] === ['email' => 'amina@example.com', 'name' => 'Amina Juma', 'phonenumber' => '255712345678']
                && $body['customizations']['title'] === 'Golden Hive'
                && $body['meta'] === ['order' => $order->number];
        });
    }

    public function test_sends_card_payments_to_the_card_option(): void
    {
        [$order, $payment] = $this->orderWithPayment(PaymentMethod::Card);
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['link' => 'https://x.test/p']])]);

        (new FlutterwaveGateway)->initiate($order, $payment);

        Http::assertSent(fn (HttpRequest $request) => $request['payment_options'] === 'card');
    }

    public function test_sends_amounts_in_major_units_for_currencies_with_cents(): void
    {
        [$order, $payment] = $this->orderWithPayment();
        $payment->update(['amount' => 1250, 'currency' => 'USD']);
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['link' => 'https://x.test/p']])]);

        (new FlutterwaveGateway)->initiate($order, $payment->fresh());

        Http::assertSent(fn (HttpRequest $request) => $request['amount'] == 12.5 && $request['currency'] === 'USD');
    }

    public static function failedInitiations(): array
    {
        return [
            'provider error status' => [fn () => Http::response(['status' => 'error', 'message' => 'Invalid key'], 200)],
            'server error' => [fn () => Http::response('boom', 500)],
            'no link returned' => [fn () => Http::response(['status' => 'success', 'data' => []], 200)],
            'network failure' => [fn () => fn () => throw new ConnectionException('timeout')],
        ];
    }

    #[DataProvider('failedInitiations')]
    public function test_turns_provider_trouble_into_a_message_for_the_shopper(\Closure $response): void
    {
        [$order, $payment] = $this->orderWithPayment();
        Http::fake(['*' => $response()]);

        $this->expectException(PaymentException::class);

        (new FlutterwaveGateway)->initiate($order, $payment);
    }

    public function test_verifies_a_successful_transaction_from_its_reference(): void
    {
        [, $payment] = $this->orderWithPayment();
        Http::fake(['api.flutterwave.test/v3/transactions/verify_by_reference*' => Http::response([
            'status' => 'success',
            'data' => ['id' => 285959875, 'tx_ref' => $payment->reference, 'status' => 'successful', 'amount' => 59000, 'currency' => 'TZS'],
        ])]);

        $event = (new FlutterwaveGateway)->verify($payment);

        $this->assertSame(PaymentStatus::Paid, $event->status);
        $this->assertSame($payment->reference, $event->reference);
        $this->assertSame(59000, $event->amount);
        $this->assertSame('TZS', $event->currency);
        $this->assertSame('285959875', $event->providerReference);
        $this->assertSame('flw-285959875-paid', $event->eventId);
        Http::assertSent(fn (HttpRequest $request) => str_contains($request->url(), 'tx_ref='.$payment->reference) && $request->hasHeader('Authorization', 'Bearer FLWSECK_TEST-abc'));
    }

    public static function providerStatuses(): array
    {
        return [
            'failed' => ['failed', PaymentStatus::Failed],
            'pending' => ['pending', PaymentStatus::Pending],
            'anything else' => ['processing', PaymentStatus::Pending],
        ];
    }

    #[DataProvider('providerStatuses')]
    public function test_maps_other_provider_statuses(string $reported, PaymentStatus $expected): void
    {
        [, $payment] = $this->orderWithPayment();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 1, 'status' => $reported, 'amount' => 59000, 'currency' => 'TZS']])]);

        $this->assertSame($expected, (new FlutterwaveGateway)->verify($payment)->status);
    }

    public function test_a_reference_the_provider_does_not_know_yet_is_still_pending(): void
    {
        [, $payment] = $this->orderWithPayment();
        Http::fake(['*' => Http::response(['status' => 'error', 'message' => 'No transaction was found'], 404)]);

        $event = (new FlutterwaveGateway)->verify($payment);

        $this->assertSame(PaymentStatus::Pending, $event->status);
        $this->assertFalse($event->isFinal());
    }

    public function test_cannot_verify_when_the_provider_is_unreachable(): void
    {
        [, $payment] = $this->orderWithPayment();
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->expectException(PaymentException::class);

        (new FlutterwaveGateway)->verify($payment);
    }

    public function test_a_webhook_is_only_a_nudge_the_status_comes_from_the_api(): void
    {
        [, $payment] = $this->orderWithPayment();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 7, 'status' => 'failed', 'amount' => 59000, 'currency' => 'TZS']])]);

        // The webhook body claims success; Flutterwave's API says the payment failed.
        $event = (new FlutterwaveGateway)->parseWebhook($this->webhook([
            'event' => 'charge.completed',
            'data' => ['id' => 7, 'tx_ref' => $payment->reference, 'status' => 'successful', 'amount' => 59000, 'currency' => 'TZS'],
        ]));

        $this->assertSame(PaymentStatus::Failed, $event->status);
    }

    public static function badWebhooks(): array
    {
        return [
            'wrong hash' => [['data' => ['tx_ref' => 'R']], 'not-the-hash'],
            'empty hash' => [['data' => ['tx_ref' => 'R']], ''],
            'no reference' => [['data' => []], 'my-secret-hash'],
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('badWebhooks')]
    public function test_rejects_unauthenticated_or_unreadable_webhooks_without_calling_the_provider(array $body, string $hash): void
    {
        try {
            (new FlutterwaveGateway)->parseWebhook($this->webhook($body, $hash));
            $this->fail('Expected an InvalidWebhookException.');
        } catch (InvalidWebhookException) {
            Http::assertNothingSent();
        }
    }

    public function test_refuses_every_webhook_when_no_secret_hash_is_configured(): void
    {
        config(['payments.flutterwave.secret_hash' => '']);

        $this->expectException(InvalidWebhookException::class);

        (new FlutterwaveGateway)->parseWebhook($this->webhook(['data' => ['tx_ref' => 'R']], ''));
    }

    public function test_is_available_only_with_a_secret_key(): void
    {
        $this->assertTrue((new FlutterwaveGateway)->isAvailable());

        config(['payments.flutterwave.secret_key' => '']);
        $this->assertFalse((new FlutterwaveGateway)->isAvailable());
    }
}
