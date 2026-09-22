<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class FakePaymentControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function payment(): Payment
    {
        $this->enableOnlinePayments();

        return $this->placedOrder(method: PaymentMethod::MobileMoney)->payments()->sole();
    }

    public function test_shows_the_test_payment_page_with_the_amount(): void
    {
        $payment = $this->payment();

        $this->get(route('payments.fake.show', $payment->reference))
            ->assertOk()
            ->assertSeeText('fake payment provider')
            ->assertSeeText($payment->order->number)
            ->assertSeeText('Pay successfully')
            ->assertSeeText('Fail the payment');
    }

    public function test_paying_successfully_pays_the_order_and_returns_to_it(): void
    {
        Notification::fake();
        $payment = $this->payment();

        $this->post(route('payments.fake.complete', $payment->reference), ['outcome' => 'paid'])
            ->assertRedirect(route('orders.confirmation', $payment->order));

        $this->assertSame(PaymentStatus::Paid, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
    }

    public function test_failing_the_payment_leaves_the_order_open(): void
    {
        Notification::fake();
        $payment = $this->payment();

        $this->post(route('payments.fake.complete', $payment->reference), ['outcome' => 'failed'])
            ->assertRedirect(route('orders.confirmation', $payment->order));

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Pending, $payment->order->fresh()->status);
    }

    public function test_rejects_an_outcome_it_does_not_know(): void
    {
        $payment = $this->payment();

        $this->post(route('payments.fake.complete', $payment->reference), ['outcome' => 'refunded'])
            ->assertSessionHasErrors('outcome');

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }

    public function test_is_a_404_in_production_and_for_unknown_or_real_gateway_payments(): void
    {
        $payment = $this->payment();
        $real = Payment::factory()->forOrder($payment->order, 'flutterwave')->create();

        $this->get(route('payments.fake.show', 'GH-0000-000000-9'))->assertNotFound();
        $this->get(route('payments.fake.show', $real->reference))->assertNotFound();

        $this->app['env'] = 'production';
        $this->get(route('payments.fake.show', $payment->reference))->assertNotFound();
        // Outside the testing environment CSRF protection is live, so send a valid token.
        $this->withSession(['_token' => 'token'])
            ->post(route('payments.fake.complete', $payment->reference), ['_token' => 'token', 'outcome' => 'paid'])
            ->assertNotFound();
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
    }
}
