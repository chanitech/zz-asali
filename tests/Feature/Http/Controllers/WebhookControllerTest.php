<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Payments\Gateways\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class WebhookControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function fakePayment(): Payment
    {
        $this->enableOnlinePayments();

        return $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postFake(array $payload, ?string $signature = null)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks/fake', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FAKE_SIGNATURE' => $signature ?? FakeGateway::sign($body),
        ], $body);
    }

    private function paidPayload(Payment $payment, string $id = 'evt-1'): array
    {
        return ['id' => $id, 'reference' => $payment->reference, 'status' => 'paid', 'amount' => $payment->amount, 'currency' => $payment->currency];
    }

    public function test_a_signed_paid_notification_pays_the_order(): void
    {
        Notification::fake();
        $payment = $this->fakePayment();

        $this->postFake($this->paidPayload($payment))
            ->assertOk()
            ->assertExactJson(['status' => 'processed']);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
    }

    public function test_answers_a_replay_with_200_and_does_nothing_more(): void
    {
        Notification::fake();
        $payment = $this->fakePayment();
        $this->postFake($this->paidPayload($payment));

        $this->postFake($this->paidPayload($payment))
            ->assertOk()
            ->assertExactJson(['status' => 'duplicate']);

        $this->assertSame(2, $payment->order->statusHistory()->count());
    }

    public function test_refuses_a_bad_or_missing_signature_and_changes_nothing(): void
    {
        $payment = $this->fakePayment();

        $this->postFake($this->paidPayload($payment), 'not-the-signature')->assertUnauthorized();
        $this->postJson('/webhooks/fake', $this->paidPayload($payment))->assertUnauthorized();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertDatabaseCount('webhook_events', 0);
    }

    public function test_a_payment_for_the_wrong_amount_is_acknowledged_but_not_accepted(): void
    {
        $payment = $this->fakePayment();

        $this->postFake(['amount' => 1] + $this->paidPayload($payment))
            ->assertOk()
            ->assertExactJson(['status' => 'mismatch']);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_answers_404_for_an_unknown_gateway(): void
    {
        $this->postJson('/webhooks/nonsense', [])->assertNotFound();
    }

    public function test_answers_404_for_a_gateway_that_is_not_configured(): void
    {
        config(['payments.flutterwave.secret_key' => '']);

        $this->postJson('/webhooks/flutterwave', [])->assertNotFound();
    }

    public function test_the_fake_gateway_has_no_webhook_in_production(): void
    {
        $payment = $this->fakePayment();
        $this->app['env'] = 'production';

        $this->postFake($this->paidPayload($payment))->assertNotFound();

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_cash_on_delivery_has_no_webhook(): void
    {
        $this->postJson('/webhooks/cod', [])->assertUnauthorized();
    }

    public function test_flutterwave_payments_are_confirmed_against_the_providers_api(): void
    {
        Notification::fake();
        Http::preventStrayRequests();
        config([
            'payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'flutterwave'],
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
            'payments.flutterwave.secret_hash' => 'my-secret-hash',
            'payments.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
        ]);
        $payment = $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 99, 'status' => 'successful', 'amount' => $payment->amount, 'currency' => $payment->currency]])]);

        $this->postJson('/webhooks/flutterwave', ['event' => 'charge.completed', 'data' => ['id' => 99, 'tx_ref' => $payment->reference, 'status' => 'successful']], ['verif-hash' => 'my-secret-hash'])
            ->assertOk()
            ->assertExactJson(['status' => 'processed']);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_a_flutterwave_webhook_cannot_pay_an_order_the_api_says_failed(): void
    {
        Http::preventStrayRequests();
        config([
            'payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'flutterwave'],
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
            'payments.flutterwave.secret_hash' => 'my-secret-hash',
            'payments.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
        ]);
        Notification::fake();
        $payment = $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 99, 'status' => 'failed', 'amount' => $payment->amount, 'currency' => $payment->currency]])]);

        $this->postJson('/webhooks/flutterwave', ['data' => ['tx_ref' => $payment->reference, 'status' => 'successful']], ['verif-hash' => 'my-secret-hash'])->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $payment->order->fresh()->status);
    }

    public function test_a_flutterwave_webhook_with_the_wrong_hash_is_refused_without_calling_the_api(): void
    {
        Http::preventStrayRequests();
        config(['payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc', 'payments.flutterwave.secret_hash' => 'my-secret-hash']);

        $this->postJson('/webhooks/flutterwave', ['data' => ['tx_ref' => 'R']], ['verif-hash' => 'guess'])->assertUnauthorized();

        Http::assertNothingSent();
    }
}
