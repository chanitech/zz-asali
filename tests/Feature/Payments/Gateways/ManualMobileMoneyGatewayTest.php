<?php

namespace Tests\Feature\Payments\Gateways;

use App\Exceptions\InvalidWebhookException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Payments\Gateways\ManualMobileMoneyGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class ManualMobileMoneyGatewayTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_the_amount_and_reference_in_the_default_instructions(): void
    {
        $order = Order::factory()->awaitingPayment()->create(['total' => 59000]);
        $payment = Payment::factory()->forOrder($order, 'manual')->create();

        $initiation = (new ManualMobileMoneyGateway)->initiate($order, $payment);

        $this->assertNull($initiation->redirectUrl);
        $this->assertStringContainsString('TSh 59,000', $initiation->instructions);
        $this->assertStringContainsString($payment->reference, $initiation->instructions);
    }

    public function test_uses_the_shops_own_instructions_when_set(): void
    {
        Setting::put('payments.manual_instructions', 'Lipa Namba 123456 (Golden Hive). Send {amount} and quote {reference}.');
        $order = Order::factory()->awaitingPayment()->create(['total' => 12000]);
        $payment = Payment::factory()->forOrder($order, 'manual')->create();

        $initiation = (new ManualMobileMoneyGateway)->initiate($order, $payment);

        $this->assertSame("Lipa Namba 123456 (Golden Hive). Send TSh 12,000 and quote {$payment->reference}.", $initiation->instructions);
    }

    public function test_has_nothing_to_verify_or_receive(): void
    {
        $this->assertNull((new ManualMobileMoneyGateway)->verify(new Payment));

        $this->expectException(InvalidWebhookException::class);
        (new ManualMobileMoneyGateway)->parseWebhook(Request::create('/webhooks/manual', 'POST'));
    }
}
