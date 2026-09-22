<?php

namespace Tests\Feature\Actions\Payments;

use App\Actions\Payments\SyncPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class SyncPaymentTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function flutterwaveOrder(): Payment
    {
        Http::preventStrayRequests();
        config([
            'payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'flutterwave'],
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
            'payments.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
        ]);

        return $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
    }

    public function test_a_shopper_returning_before_the_webhook_gets_their_payment_recorded(): void
    {
        Notification::fake();
        $payment = $this->flutterwaveOrder();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 42, 'status' => 'successful', 'amount' => $payment->amount, 'currency' => $payment->currency]])]);

        $this->app->make(SyncPayment::class)->handle($payment);

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
    }

    public function test_a_provider_that_says_pending_changes_nothing(): void
    {
        $payment = $this->flutterwaveOrder();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 42, 'status' => 'pending', 'amount' => $payment->amount, 'currency' => $payment->currency]])]);

        $this->app->make(SyncPayment::class)->handle($payment);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_an_unreachable_provider_is_not_the_shoppers_problem(): void
    {
        $payment = $this->flutterwaveOrder();
        Http::fake(['*' => fn () => throw new ConnectionException('timeout')]);

        $this->app->make(SyncPayment::class)->handle($payment);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_gateways_that_cannot_be_asked_leave_the_payment_alone(): void
    {
        $this->enableOnlinePayments();
        $payment = $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();

        $this->app->make(SyncPayment::class)->handle($payment);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }
}
