<?php

namespace Tests\Feature\Payments\Gateways;

use App\Enums\PaymentStatus;
use App\Exceptions\InvalidWebhookException;
use App\Models\Order;
use App\Models\Payment;
use App\Payments\Gateways\FakeGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FakeGatewayTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $payload
     */
    private function signed(array $payload, ?string $signature = null): Request
    {
        $body = json_encode($payload);

        return Request::create('/webhooks/fake', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_'.strtoupper(str_replace('-', '_', FakeGateway::SIGNATURE_HEADER)) => $signature ?? FakeGateway::sign($body),
        ], $body);
    }

    public function test_sends_the_shopper_to_the_local_payment_page(): void
    {
        $order = Order::factory()->awaitingPayment()->create();
        $payment = Payment::factory()->forOrder($order)->create();

        $initiation = (new FakeGateway)->initiate($order, $payment);

        $this->assertSame(route('payments.fake.show', $payment->reference), $initiation->redirectUrl);
    }

    public function test_reads_a_correctly_signed_webhook(): void
    {
        $event = (new FakeGateway)->parseWebhook($this->signed([
            'id' => 'abc', 'reference' => 'GH-2026-000001-1', 'status' => 'paid', 'amount' => 59000, 'currency' => 'TZS',
        ]));

        $this->assertSame('fake-abc', $event->eventId);
        $this->assertSame('GH-2026-000001-1', $event->reference);
        $this->assertSame(PaymentStatus::Paid, $event->status);
        $this->assertSame(59000, $event->amount);
        $this->assertSame('TZS', $event->currency);
    }

    public static function statuses(): array
    {
        return ['paid' => ['paid', PaymentStatus::Paid], 'failed' => ['failed', PaymentStatus::Failed], 'unknown is pending' => ['whatever', PaymentStatus::Pending]];
    }

    #[DataProvider('statuses')]
    public function test_maps_the_reported_status(string $reported, PaymentStatus $expected): void
    {
        $event = (new FakeGateway)->parseWebhook($this->signed(['id' => '1', 'reference' => 'R', 'status' => $reported, 'amount' => 1, 'currency' => 'TZS']));

        $this->assertSame($expected, $event->status);
    }

    public function test_rejects_a_wrong_or_missing_signature(): void
    {
        $payload = ['id' => '1', 'reference' => 'R', 'status' => 'paid', 'amount' => 1, 'currency' => 'TZS'];

        foreach (['wrong signature' => $this->signed($payload, 'deadbeef'), 'missing signature' => Request::create('/webhooks/fake', 'POST', $payload)] as $case => $request) {
            try {
                (new FakeGateway)->parseWebhook($request);
                $this->fail("Accepted a webhook with a {$case}.");
            } catch (InvalidWebhookException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_rejects_a_body_changed_after_signing(): void
    {
        $request = $this->signed(['id' => '1', 'reference' => 'R', 'status' => 'failed', 'amount' => 1, 'currency' => 'TZS']);
        $signature = $request->header(FakeGateway::SIGNATURE_HEADER);
        $tampered = Request::create('/webhooks/fake', 'POST', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_FAKE_SIGNATURE' => $signature,
        ], json_encode(['id' => '1', 'reference' => 'R', 'status' => 'paid', 'amount' => 1, 'currency' => 'TZS']));

        $this->expectException(InvalidWebhookException::class);

        (new FakeGateway)->parseWebhook($tampered);
    }

    public function test_rejects_a_webhook_without_an_id_or_reference(): void
    {
        $this->expectException(InvalidWebhookException::class);

        (new FakeGateway)->parseWebhook($this->signed(['status' => 'paid', 'amount' => 1, 'currency' => 'TZS']));
    }

    public function test_is_unavailable_in_production_and_cannot_be_asked_for_status(): void
    {
        $this->assertTrue((new FakeGateway)->isAvailable());

        $this->app['env'] = 'production';
        $this->assertFalse((new FakeGateway)->isAvailable());
        $this->assertNull((new FakeGateway)->verify(new Payment));
    }
}
