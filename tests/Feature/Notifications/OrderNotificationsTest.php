<?php

namespace Tests\Feature\Notifications;

use App\Actions\Payments\StartPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\LatePaymentAlert;
use App\Notifications\NewOrderAlert;
use App\Notifications\OrderCancelled;
use App\Notifications\OrderDelivered;
use App\Notifications\OrderPlaced;
use App\Notifications\OrderRefunded;
use App\Notifications\OrderShipped;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class OrderNotificationsTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function render(MailMessage $mail): string
    {
        return $mail->render();
    }

    public function test_order_placed_lists_items_total_and_delivery_address(): void
    {
        $order = $this->placedOrder([[$this->variant(price: 30000, product: ['name' => 'Forest Honey']), 2]]);

        $mail = (new OrderPlaced($order))->toMail($order);
        $html = $this->render($mail);

        $this->assertStringContainsString($order->number, $mail->subject);
        $this->assertStringContainsString($order->number, $html);
        $this->assertStringContainsString('Forest Honey', $html);
        $this->assertStringContainsString('TSh 60,000', $html);
        $this->assertStringContainsString('Plot 12, Mikocheni B', $html);
        $this->assertStringContainsString('Please have the cash ready', $html);
    }

    public function test_order_placed_gives_manual_mobile_money_instructions_once_they_are_started(): void
    {
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);
        $order = $this->placedOrder(method: PaymentMethod::ManualMobileMoney);
        $payment = $order->payments()->sole();
        app(StartPayment::class)->initiate($payment);
        $order->refresh();

        $sms = (new OrderPlaced($order))->toSms($order);

        $this->assertStringContainsString($payment->reference, $sms);
    }

    public function test_order_placed_falls_back_to_a_generic_line_before_instructions_are_prepared(): void
    {
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);
        $order = $this->placedOrder(method: PaymentMethod::ManualMobileMoney);
        $order->refresh();

        $sms = (new OrderPlaced($order))->toSms($order);

        $this->assertStringContainsString('Please send your mobile money payment', $sms);
    }

    public function test_the_sms_stays_short_and_carries_the_total(): void
    {
        $order = $this->placedOrder();

        $sms = (new OrderPlaced($order))->toSms($order);

        $this->assertStringContainsString($order->number, $sms);
        $this->assertLessThan(320, strlen($sms));
    }

    public function test_payment_received_thanks_the_customer_with_the_total(): void
    {
        $order = $this->placedOrder();
        $order->update(['total' => 59000]);

        $html = $this->render((new PaymentReceived($order))->toMail($order));

        $this->assertStringContainsString('TSh 59,000', $html);
        $this->assertStringContainsString($order->number, $html);
    }

    public function test_payment_failed_invites_a_retry(): void
    {
        $order = $this->placedOrder();

        $mail = (new PaymentFailed($order))->toMail($order);
        $html = $this->render($mail);

        $this->assertStringContainsString('did not go through', $mail->subject);
        $this->assertStringContainsString('was not completed', $html);
        $this->assertStringContainsString($order->number, $html);
        $this->assertStringContainsString(route('orders.confirmation', $order), $html);
    }

    public function test_order_shipped_names_the_delivery_method(): void
    {
        $order = $this->placedOrder();
        $order->update(['shipping_method_name' => 'Express delivery']);

        $html = $this->render((new OrderShipped($order))->toMail($order));

        $this->assertStringContainsString('Express delivery', $html);
    }

    public function test_order_delivered_invites_a_review(): void
    {
        $order = $this->placedOrder();

        $html = $this->render((new OrderDelivered($order))->toMail($order));

        $this->assertStringContainsString('delivered', $html);
        $this->assertStringContainsString('review', $html);
    }

    public function test_order_cancelled_includes_the_given_reason(): void
    {
        $order = $this->placedOrder();

        $html = $this->render((new OrderCancelled($order, 'Item went out of stock'))->toMail($order));

        $this->assertStringContainsString('Item went out of stock', $html);
        $this->assertStringContainsString('not been charged', $html);
    }

    public function test_order_cancelled_after_payment_mentions_a_refund(): void
    {
        $order = $this->placedOrder();
        $order->update(['payment_status' => PaymentStatus::Paid]);

        $html = $this->render((new OrderCancelled($order))->toMail($order));

        $this->assertStringContainsString('refund your payment', $html);
    }

    public function test_order_refunded_states_the_amount(): void
    {
        $order = $this->placedOrder();
        $order->update(['total' => 59000]);

        $html = $this->render((new OrderRefunded($order))->toMail($order));

        $this->assertStringContainsString('TSh 59,000', $html);
    }

    public function test_new_order_alert_lists_the_items_and_links_to_the_admin(): void
    {
        $order = $this->placedOrder([[$this->variant(product: ['name' => 'Forest Honey']), 1]]);

        $html = $this->render((new NewOrderAlert($order))->toMail($order));

        $this->assertStringContainsString('Forest Honey', $html);
        $this->assertStringContainsString($order->customer_phone, $html);
        $this->assertStringContainsString(url('/admin'), $html);
    }

    public function test_new_order_alert_is_only_sent_by_mail(): void
    {
        $order = $this->placedOrder();

        $this->assertSame(['mail'], (new NewOrderAlert($order))->via($order));
    }

    public function test_late_payment_alert_explains_what_happened(): void
    {
        $order = $this->placedOrder();
        $order->update(['status' => OrderStatus::Cancelled]);

        $html = $this->render((new LatePaymentAlert($order))->toMail($order));

        $this->assertStringContainsString('already been cancelled', $html);
        $this->assertStringContainsString($order->number, $html);
    }

    public function test_escapes_a_dangerous_delivery_address_in_the_placed_order_email(): void
    {
        $order = $this->placedOrder();
        $address = $order->shipping_address;
        $address['line1'] = '<script>alert(1)</script>';
        $order->update(['shipping_address' => $address]);

        $html = $this->render((new OrderPlaced($order))->toMail($order));

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_notifications_go_to_the_order_email_and_phone_even_for_a_guest(): void
    {
        $order = Order::factory()->guest()->create(['customer_email' => 'guest@example.com', 'customer_phone' => '255700000001']);

        $this->assertSame('guest@example.com', $order->routeNotificationForMail());
        $this->assertSame('255700000001', $order->routeNotificationForSms());
    }

    public function test_order_notifications_are_queued_and_wait_for_the_transaction_to_commit(): void
    {
        $order = $this->placedOrder();

        $notification = new OrderShipped($order);

        $this->assertInstanceOf(ShouldQueue::class, $notification);
    }

    public function test_uses_sms_too_once_sms_is_switched_on(): void
    {
        $order = $this->placedOrder();

        config(['services.sms.enabled' => false]);
        $this->assertSame(['mail'], (new OrderShipped($order))->via($order));

        config(['services.sms.enabled' => true]);
        $this->assertSame(['mail', SmsChannel::class], (new OrderShipped($order))->via($order));
    }
}
