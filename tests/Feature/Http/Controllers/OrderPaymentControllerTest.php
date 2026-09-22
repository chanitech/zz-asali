<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsCarts;
use Tests\TestCase;

class OrderPaymentControllerTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private function awaitingOrder(): Order
    {
        $this->enableOnlinePayments();

        return $this->placedOrder(method: PaymentMethod::MobileMoney);
    }

    public function test_starting_another_attempt_sends_the_shopper_to_the_provider(): void
    {
        $order = $this->awaitingOrder();

        $response = $this->post(route('orders.payments.store', $order), ['method' => 'card']);

        $second = $order->payments()->latest('id')->first();
        $this->assertSame($order->number.'-2', $second->reference);
        $this->assertSame(PaymentMethod::Card, $second->method);
        $response->assertRedirect(route('payments.fake.show', $second->reference));
    }

    public function test_manual_payment_shows_the_instructions_on_the_order_page(): void
    {
        $order = $this->awaitingOrder();
        config(['payments.methods.manual_mobile_money' => ['enabled' => true, 'gateway' => 'manual']]);

        $this->post(route('orders.payments.store', $order), ['method' => 'manual_mobile_money'])
            ->assertRedirect(route('orders.confirmation', $order));

        $this->get(route('orders.confirmation', $order))->assertSeeText($order->number.'-2');
    }

    public static function unacceptableMethods(): array
    {
        return [
            'missing' => [[]],
            'cash on delivery' => [['method' => 'cod']],
            'unknown' => [['method' => 'bitcoin']],
            'a method that is switched off' => [['method' => 'manual_mobile_money']],
        ];
    }

    /**
     * @param  array<string, string>  $data
     */
    #[DataProvider('unacceptableMethods')]
    public function test_rejects_a_method_that_is_not_offered(array $data): void
    {
        $order = $this->awaitingOrder();

        $this->post(route('orders.payments.store', $order), $data)->assertSessionHasErrors('method');

        $this->assertSame(1, $order->payments()->count());
    }

    public function test_an_order_that_can_no_longer_be_paid_says_so(): void
    {
        $order = $this->awaitingOrder();
        $order->update(['status' => OrderStatus::Cancelled]);

        $this->post(route('orders.payments.store', $order), ['method' => 'mobile_money'])
            ->assertRedirect(route('orders.confirmation', $order))
            ->assertSessionHas('payment_error', 'This order can no longer be paid.');
    }

    public function test_a_paid_order_cannot_be_paid_again(): void
    {
        $order = $this->awaitingOrder();
        $order->update(['payment_status' => PaymentStatus::Paid]);

        $this->post(route('orders.payments.store', $order), ['method' => 'mobile_money'])
            ->assertSessionHas('payment_error');

        $this->assertSame(1, $order->payments()->count());
    }

    public function test_an_unknown_link_is_a_404(): void
    {
        $this->post('/order/'.str_repeat('z', 48).'/payments', ['method' => 'mobile_money'])->assertNotFound();
    }

    public function test_the_order_number_is_not_a_key_to_pay_with(): void
    {
        $order = $this->awaitingOrder();

        $this->post('/order/'.$order->number.'/payments', ['method' => 'mobile_money'])->assertNotFound();
    }
}
