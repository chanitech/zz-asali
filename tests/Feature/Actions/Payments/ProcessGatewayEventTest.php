<?php

namespace Tests\Feature\Actions\Payments;

use App\Actions\Payments\ProcessGatewayEvent;
use App\Enums\GatewayOutcome;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\WebhookEvent;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentReceived;
use App\Payments\GatewayEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class ProcessGatewayEventTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function awaitingPayment(): Payment
    {
        $this->enableOnlinePayments();

        return $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
    }

    private function event(Payment $payment, PaymentStatus $status = PaymentStatus::Paid, string $id = 'evt-1', ?int $amount = null, ?string $currency = null): GatewayEvent
    {
        return new GatewayEvent($id, $payment->reference, $status, $amount ?? $payment->amount, $currency ?? $payment->currency, 'PROV-1');
    }

    private function process(GatewayEvent $event, string $gateway = 'fake'): GatewayOutcome
    {
        return $this->app->make(ProcessGatewayEvent::class)->handle($gateway, $event);
    }

    public function test_a_paid_event_pays_the_order(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment));

        $this->assertSame(GatewayOutcome::Processed, $outcome);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame('PROV-1', $payment->fresh()->provider_reference);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
        Notification::assertSentTo($payment->order, PaymentReceived::class);
    }

    public function test_remembers_each_delivery_as_processed(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();

        $this->process($this->event($payment, id: 'evt-9'));

        $record = WebhookEvent::where('gateway', 'fake')->where('event_id', 'evt-9')->sole();
        $this->assertNotNull($record->processed_at);
    }

    public function test_a_replayed_event_is_ignored(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();
        $event = $this->event($payment);

        $this->process($event);
        $outcome = $this->process($event);

        $this->assertSame(GatewayOutcome::Duplicate, $outcome);
        $this->assertSame(2, $payment->order->statusHistory()->count());
        Notification::assertSentToTimes($payment->order, PaymentReceived::class, 1);
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_a_second_paid_event_with_a_new_id_cannot_pay_twice(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();
        $units = $payment->order->items()->first()->product->units_sold;

        $this->process($this->event($payment, id: 'evt-1'));
        $this->process($this->event($payment, id: 'evt-2'));

        $this->assertSame(2, $payment->order->statusHistory()->count());
        $this->assertSame($units + 1, $payment->order->items()->first()->product->fresh()->units_sold);
    }

    public function test_an_event_left_unfinished_by_a_crash_is_processed_on_the_retry(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();
        WebhookEvent::create(['gateway' => 'fake', 'event_id' => 'evt-1', 'payload' => []]);

        $outcome = $this->process($this->event($payment));

        $this->assertSame(GatewayOutcome::Processed, $outcome);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_events_about_unknown_payments_are_acknowledged_but_ignored(): void
    {
        $outcome = $this->process(new GatewayEvent('evt-1', 'GH-0000-000000-1', PaymentStatus::Paid, 1000, 'TZS'));

        $this->assertSame(GatewayOutcome::Ignored, $outcome);
    }

    public function test_a_payment_is_matched_within_its_own_gateway_only(): void
    {
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment), gateway: 'flutterwave');

        $this->assertSame(GatewayOutcome::Ignored, $outcome);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_a_pending_event_carries_no_news(): void
    {
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment, PaymentStatus::Pending));

        $this->assertSame(GatewayOutcome::Ignored, $outcome);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_never_accepts_a_payment_for_the_wrong_amount(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment, amount: $payment->amount - 1));

        $this->assertSame(GatewayOutcome::Mismatch, $outcome);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $payment->order->fresh()->status);
        $this->assertStringContainsString('expected', $payment->fresh()->failure_reason);
        Notification::assertNotSentTo($payment->order, PaymentReceived::class);
    }

    public function test_never_accepts_a_payment_in_the_wrong_currency(): void
    {
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment, currency: 'USD'));

        $this->assertSame(GatewayOutcome::Mismatch, $outcome);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_a_currency_code_is_compared_regardless_of_case(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();

        $this->process($this->event($payment, currency: strtolower($payment->currency)));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
    }

    public function test_a_failed_event_fails_the_payment_but_keeps_the_order_open_for_a_retry(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();

        $outcome = $this->process($this->event($payment, PaymentStatus::Failed));

        $this->assertSame(GatewayOutcome::Processed, $outcome);
        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame('The payment was declined or cancelled.', $payment->fresh()->failure_reason);
        $this->assertSame(OrderStatus::Pending, $payment->order->fresh()->status);
        $this->assertNotNull($payment->order->fresh()->expires_at);
        Notification::assertSentTo($payment->order, PaymentFailed::class);
    }

    public function test_a_failure_report_cannot_undo_a_payment_that_already_succeeded(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();
        $this->process($this->event($payment, id: 'evt-1'));

        $this->process($this->event($payment, PaymentStatus::Failed, id: 'evt-2'));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        Notification::assertNotSentTo($payment->order, PaymentFailed::class);
    }

    public function test_a_failure_for_an_order_that_is_already_cancelled_is_not_announced(): void
    {
        Notification::fake();
        $payment = $this->awaitingPayment();
        $payment->order->update(['status' => OrderStatus::Cancelled]);

        $this->process($this->event($payment, PaymentStatus::Failed));

        Notification::assertNotSentTo($payment->order, PaymentFailed::class);
    }
}
