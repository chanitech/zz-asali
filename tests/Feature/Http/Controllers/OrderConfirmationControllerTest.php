<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class OrderConfirmationControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    public function test_a_guest_can_open_their_order_with_the_link_they_were_given(): void
    {
        $order = Order::factory()->guest()->withItems(2)->create(['customer_name' => 'Amina Juma', 'customer_phone' => '255712345678']);
        $order->update(['shipping_method_name' => 'Standard delivery']);

        $response = $this->get(route('orders.confirmation', $order))->assertOk();

        $response->assertSeeText('Thank you, Amina!')
            ->assertSeeText($order->number)
            ->assertSeeText('255712345678')
            ->assertSeeText('Standard delivery');

        foreach ($order->items as $item) {
            $response->assertSeeText($item->product_name);
        }
    }

    public function test_shows_the_totals(): void
    {
        $order = Order::factory()->guest()->create([
            'subtotal' => 85000, 'discount_total' => 8500, 'shipping_total' => 5000, 'total' => 81500, 'coupon_code' => 'WELCOME10',
        ]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('TSh 85,000')
            ->assertSeeText('Discount (WELCOME10)')
            ->assertSeeText('TSh 8,500')
            ->assertSeeText('TSh 5,000')
            ->assertSeeText('TSh 81,500');
    }

    public function test_tells_a_cash_on_delivery_customer_how_much_to_have_ready(): void
    {
        $order = Order::factory()->guest()->create(['payment_method' => PaymentMethod::CashOnDelivery, 'subtotal' => 30000, 'total' => 35000]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('Cash on delivery. Please have TSh 35,000 ready when your order arrives.');
    }

    public function test_the_page_is_private_and_kept_out_of_search_engines(): void
    {
        $order = Order::factory()->guest()->create();

        $response = $this->get(route('orders.confirmation', $order))
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
    }

    public function test_an_unknown_token_is_a_404(): void
    {
        $this->get('/order/'.str_repeat('x', 48))->assertNotFound();
    }

    public function test_the_order_number_alone_does_not_open_an_order(): void
    {
        $order = Order::factory()->guest()->create();

        $this->get('/order/'.$order->number)->assertNotFound();
    }

    public function test_escapes_what_the_customer_typed(): void
    {
        $order = Order::factory()->guest()->create([
            'customer_name' => '<script>alert("name")</script>',
            'notes' => '<img src=x onerror=alert("note")>',
            'shipping_address' => [
                'recipient_name' => '<b>Bold</b>', 'phone' => '1', 'line1' => '<script>alert("street")</script>',
                'line2' => null, 'city' => 'Dar', 'region' => 'Dar es Salaam', 'country' => 'TZ',
            ],
        ]);

        $this->get(route('orders.confirmation', $order))
            ->assertDontSee('<script>alert("name")</script>', false)
            ->assertDontSee('<script>alert("street")</script>', false)
            ->assertDontSee('<img src=x onerror', false)
            ->assertDontSee('<b>Bold</b>', false)
            ->assertSee('&lt;script&gt;alert(', false);
    }

    public function test_an_order_waiting_for_payment_offers_to_pay_and_says_how_long_it_is_held(): void
    {
        $this->enableOnlinePayments();
        $order = $this->placedOrder(method: PaymentMethod::MobileMoney);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('Almost there, Amina!')
            ->assertSeeText('It is confirmed once we receive your payment.')
            ->assertSeeText("We'll hold your items until")
            ->assertSee(route('orders.payments.store', $order), false)
            ->assertSeeText('Mobile money')
            ->assertSeeText('Card')
            ->assertDontSeeText('Payment received');
    }

    public function test_a_paid_order_shows_the_payment_as_received_and_no_pay_button(): void
    {
        $order = Order::factory()->guest()->create(['status' => OrderStatus::Paid, 'payment_status' => PaymentStatus::Paid, 'payment_method' => PaymentMethod::MobileMoney]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('Payment received. Thank you!')
            ->assertDontSee(route('orders.payments.store', $order), false);
    }

    public function test_a_cancelled_order_says_it_is_no_longer_active(): void
    {
        $order = Order::factory()->guest()->awaitingPayment()->create(['status' => OrderStatus::Cancelled]);

        $this->get(route('orders.confirmation', $order))
            ->assertSeeText('This order was cancelled')
            ->assertDontSee(route('orders.payments.store', $order), false);
    }

    public function test_after_a_failed_attempt_the_shopper_is_invited_to_try_again(): void
    {
        $this->enableOnlinePayments();
        $order = $this->placedOrder(method: PaymentMethod::MobileMoney);
        $order->payments()->sole()->update(['status' => PaymentStatus::Failed]);

        $this->get(route('orders.confirmation', $order))->assertSeeText('Try again with');
    }

    public function test_shows_manual_payment_instructions(): void
    {
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);
        $order = $this->placedOrder(method: PaymentMethod::ManualMobileMoney);
        $payment = $order->payments()->sole();
        $payment->update(['payload' => ['instructions' => 'Send TSh 15,000 to Lipa Namba 123456.']]);

        $this->get(route('orders.confirmation', $order))->assertSeeText('Send TSh 15,000 to Lipa Namba 123456.');
    }

    public function test_shows_a_payment_error_carried_over_from_a_failed_start(): void
    {
        $order = Order::factory()->guest()->awaitingPayment()->create();

        $this->withSession(['payment_error' => 'We could not reach the payment provider.'])
            ->get(route('orders.confirmation', $order))
            ->assertSeeText('We could not reach the payment provider.');
    }

    public function test_returning_from_the_provider_confirms_the_payment_without_waiting_for_the_webhook(): void
    {
        Notification::fake();
        Http::preventStrayRequests();
        config([
            'payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'flutterwave'],
            'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc',
            'payments.flutterwave.base_url' => 'https://api.flutterwave.test/v3',
        ]);
        $order = $this->placedOrder(method: PaymentMethod::MobileMoney);
        $payment = $order->payments()->sole();
        Http::fake(['*' => Http::response(['status' => 'success', 'data' => ['id' => 5, 'status' => 'successful', 'amount' => $payment->amount, 'currency' => $payment->currency]])]);

        $this->get(route('orders.confirmation', ['order' => $order, 'return' => 1]))
            ->assertSeeText('Payment received. Thank you!');

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
    }

    public function test_the_provider_is_only_asked_when_the_shopper_returns(): void
    {
        Http::preventStrayRequests();
        config(['payments.methods.mobile_money' => ['enabled' => true, 'gateway' => 'flutterwave'], 'payments.flutterwave.secret_key' => 'FLWSECK_TEST-abc']);
        $order = $this->placedOrder(method: PaymentMethod::MobileMoney);

        $this->get(route('orders.confirmation', $order))->assertOk();

        Http::assertNothingSent();
    }

    public function test_a_paid_order_does_not_bother_the_provider_on_return(): void
    {
        Http::preventStrayRequests();
        $order = Order::factory()->guest()->create(['payment_status' => PaymentStatus::Paid, 'payment_method' => PaymentMethod::MobileMoney]);
        Payment::factory()->forOrder($order, 'flutterwave')->paid()->create();

        $this->get(route('orders.confirmation', ['order' => $order, 'return' => 1]))->assertOk();

        Http::assertNothingSent();
    }
}
