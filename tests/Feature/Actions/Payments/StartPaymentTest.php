<?php

namespace Tests\Feature\Actions\Payments;

use App\Actions\Payments\StartPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class StartPaymentTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function start(): StartPayment
    {
        return $this->app->make(StartPayment::class);
    }

    private function awaitingOrder(PaymentMethod $method = PaymentMethod::MobileMoney): Order
    {
        $this->enableOnlinePayments();

        return $this->placedOrder(method: $method);
    }

    public function test_sends_the_payment_to_its_provider_and_remembers_the_link(): void
    {
        $order = $this->awaitingOrder();
        $payment = $order->payments()->sole();

        $initiation = $this->start()->initiate($payment);

        $expected = route('payments.fake.show', $payment->reference);
        $this->assertSame($expected, $initiation->redirectUrl);
        $this->assertSame($expected, $payment->fresh()->payload['redirect_url']);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_remembers_manual_payment_instructions(): void
    {
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);
        $order = $this->placedOrder(method: PaymentMethod::ManualMobileMoney);
        $payment = $order->payments()->sole();

        $initiation = $this->start()->initiate($payment);

        $this->assertNull($initiation->redirectUrl);
        $this->assertStringContainsString($payment->reference, $payment->fresh()->payload['instructions']);
    }

    public function test_marks_the_payment_failed_when_the_provider_cannot_start_it(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response('boom', 500)]);
        config([
            'payments.methods.card' => ['enabled' => true, 'gateway' => 'flutterwave'],
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
        ]);
        $order = $this->placedOrder(method: PaymentMethod::Card);
        $payment = $order->payments()->sole();

        try {
            $this->start()->initiate($payment);
            $this->fail('Expected a PaymentException.');
        } catch (PaymentException $e) {
            $this->assertSame('The payment provider could not start your payment. Please try again.', $e->getMessage());
        }

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame($e->getMessage(), $payment->fresh()->failure_reason);
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_retry_makes_the_next_numbered_attempt_with_the_chosen_method(): void
    {
        $order = $this->awaitingOrder(PaymentMethod::MobileMoney);
        $first = $order->payments()->sole();

        $second = $this->start()->retry($order, PaymentMethod::Card);

        $this->assertSame($order->number.'-2', $second->reference);
        $this->assertSame('fake', $second->gateway);
        $this->assertSame(PaymentMethod::Card, $second->method);
        $this->assertSame(PaymentStatus::Pending, $second->status);
        $this->assertSame($order->total, $second->amount);
        $this->assertSame(PaymentMethod::Card, $order->fresh()->payment_method);
        $this->assertSame(PaymentStatus::Pending, $first->fresh()->status);
    }

    public function test_a_retry_never_shortens_the_time_the_order_is_held(): void
    {
        $order = $this->awaitingOrder(PaymentMethod::MobileMoney);
        $longer = now()->addHours(5);
        $order->update(['expires_at' => $longer]);

        $this->start()->retry($order, PaymentMethod::Card);

        $this->assertSame($longer->timestamp, $order->fresh()->expires_at->timestamp);
    }

    public function test_a_retry_extends_an_order_that_was_about_to_lapse(): void
    {
        $this->freezeTime();
        $order = $this->awaitingOrder(PaymentMethod::MobileMoney);
        $order->update(['expires_at' => now()->addMinute()]);

        $this->start()->retry($order, PaymentMethod::MobileMoney);

        $this->assertSame(now()->addMinutes(30)->timestamp, $order->fresh()->expires_at->timestamp);
    }

    public static function unpayableOrders(): array
    {
        return [
            'already paid' => [fn (Order $order) => $order->update(['payment_status' => PaymentStatus::Paid])],
            'cancelled' => [fn (Order $order) => $order->update(['status' => OrderStatus::Cancelled])],
            'being prepared' => [fn (Order $order) => $order->update(['status' => OrderStatus::Processing])],
        ];
    }

    #[DataProvider('unpayableOrders')]
    public function test_refuses_to_retry_an_order_that_can_no_longer_be_paid(\Closure $change): void
    {
        $order = $this->awaitingOrder();
        $change($order);

        $this->expectException(PaymentException::class);
        $this->expectExceptionMessage('This order can no longer be paid.');

        $this->start()->retry($order, PaymentMethod::MobileMoney);
    }

    public function test_refuses_a_method_that_is_off_or_is_not_paid_online(): void
    {
        $order = $this->awaitingOrder();

        foreach ([PaymentMethod::CashOnDelivery, PaymentMethod::ManualMobileMoney] as $method) {
            try {
                $this->start()->retry($order, $method);
                $this->fail("Accepted {$method->value}.");
            } catch (PaymentException $e) {
                $this->assertSame('That payment method is not available.', $e->getMessage());
            }
        }

        $this->assertSame(1, Payment::count());
    }
}
