<?php

namespace Tests\Feature\Actions\Payments;

use App\Actions\Payments\MarkPaymentPaid;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LatePaymentAlert;
use App\Notifications\PaymentReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class MarkPaymentPaidTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function pay(Payment $payment, ...$arguments): void
    {
        $this->app->make(MarkPaymentPaid::class)->handle($payment, ...$arguments);
    }

    private function awaitingOrder(int $quantity = 2): array
    {
        $this->enableOnlinePayments();
        $variant = $this->variant(price: 30000, stock: 10);
        $order = $this->placedOrder([[$variant, $quantity]], method: PaymentMethod::MobileMoney);

        return [$order, $order->payments()->sole(), $variant];
    }

    public function test_confirming_a_payment_pays_the_order_and_thanks_the_customer(): void
    {
        Notification::fake();
        [$order, $payment] = $this->awaitingOrder();

        $this->pay($payment, 'FLW-123');

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertNotNull($payment->paid_at);
        $this->assertSame('FLW-123', $payment->provider_reference);

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertNotNull($order->paid_at);
        $this->assertNull($order->expires_at);

        $history = $order->statusHistory()->reorder('id')->get();
        $this->assertSame([OrderStatus::Pending, OrderStatus::Paid], $history->pluck('to_status')->all());
        $this->assertSame('Payment received', $history->last()->note);

        Notification::assertSentTo($order, PaymentReceived::class);
    }

    public function test_counts_the_units_towards_best_sellers_once_paid(): void
    {
        Notification::fake();
        [$order, $payment, $variant] = $this->awaitingOrder(quantity: 3);
        $before = $variant->product->units_sold;

        $this->pay($payment);

        $this->assertSame($before + 3, $variant->product->fresh()->units_sold);
    }

    public function test_calling_it_twice_changes_nothing_the_second_time(): void
    {
        Notification::fake();
        [$order, $payment, $variant] = $this->awaitingOrder(quantity: 2);

        $this->pay($payment);
        $this->pay($payment);

        $this->assertSame(2, $order->statusHistory()->count());
        $this->assertSame(2, $variant->product->fresh()->units_sold);
        Notification::assertSentToTimes($order, PaymentReceived::class, 1);
    }

    public function test_retires_the_other_open_attempts_for_the_order(): void
    {
        Notification::fake();
        [$order, $first] = $this->awaitingOrder();
        $second = Payment::factory()->forOrder($order)->create();

        $this->pay($second);

        $this->assertSame(PaymentStatus::Failed, $first->fresh()->status);
        $this->assertSame('Superseded by a successful payment', $first->fresh()->failure_reason);
        $this->assertSame(PaymentStatus::Paid, $second->fresh()->status);
    }

    public function test_records_who_confirmed_a_manual_payment_and_why(): void
    {
        Notification::fake();
        $this->enableOnlinePayments();
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);
        $staff = User::factory()->create();
        $order = $this->placedOrder(method: PaymentMethod::ManualMobileMoney);

        $this->pay($order->payments()->sole(), actor: $staff, note: 'M-Pesa receipt QK12345');

        $step = $order->statusHistory()->latest('id')->first();
        $this->assertSame($staff->id, $step->user_id);
        $this->assertSame('M-Pesa receipt QK12345', $step->note);
    }

    public function test_a_payment_after_the_order_was_cancelled_is_recorded_and_flagged_to_the_shop(): void
    {
        Notification::fake();
        [$order, $payment, $variant] = $this->awaitingOrder();
        $order->update(['status' => OrderStatus::Cancelled]);
        $unitsBefore = $variant->product->fresh()->units_sold;

        $this->pay($payment);

        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertStringContainsString('after the order was cancelled', $order->statusHistory()->latest('id')->first()->note);
        $this->assertSame($unitsBefore, $variant->product->fresh()->units_sold);
        Notification::assertSentOnDemand(LatePaymentAlert::class);
        Notification::assertNotSentTo($order, PaymentReceived::class);
    }

    public function test_does_not_move_an_order_that_is_already_being_prepared(): void
    {
        Notification::fake();
        [$order, $payment] = $this->awaitingOrder();
        $order->update(['status' => OrderStatus::Processing]);

        $this->pay($payment);

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_the_product_stat_is_not_bumped_for_other_products(): void
    {
        Notification::fake();
        [$order, $payment] = $this->awaitingOrder();
        $bystander = Product::factory()->create(['units_sold' => 5]);

        $this->pay($payment);

        $this->assertSame(5, $bystander->fresh()->units_sold);
    }
}
