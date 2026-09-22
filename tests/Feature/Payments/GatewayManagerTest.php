<?php

namespace Tests\Feature\Payments;

use App\Enums\PaymentMethod;
use App\Payments\GatewayManager;
use App\Payments\Gateways\CashOnDeliveryGateway;
use App\Payments\Gateways\FakeGateway;
use App\Payments\Gateways\FlutterwaveGateway;
use Tests\TestCase;

class GatewayManagerTest extends TestCase
{
    private function manager(): GatewayManager
    {
        return $this->app->make(GatewayManager::class);
    }

    public function test_only_cash_on_delivery_is_offered_by_default(): void
    {
        $this->assertSame([PaymentMethod::CashOnDelivery], $this->manager()->enabledMethods());
    }

    public function test_offers_the_methods_that_are_switched_on_in_a_stable_order(): void
    {
        config([
            'payments.methods.mobile_money.enabled' => true,
            'payments.methods.card.enabled' => true,
            'payments.methods.mobile_money.gateway' => 'fake',
            'payments.methods.card.gateway' => 'fake',
            'payments.methods.manual_mobile_money.enabled' => true,
        ]);

        $this->assertSame(
            [PaymentMethod::CashOnDelivery, PaymentMethod::MobileMoney, PaymentMethod::ManualMobileMoney, PaymentMethod::Card],
            $this->manager()->enabledMethods(),
        );
    }

    public function test_a_method_needs_its_switch_on_and_a_gateway_that_can_run(): void
    {
        config(['payments.methods.card.enabled' => true, 'payments.methods.card.gateway' => 'flutterwave', 'payments.flutterwave.secret_key' => '']);
        $this->assertFalse($this->manager()->isEnabled(PaymentMethod::Card), 'no secret key');

        config(['payments.flutterwave.secret_key' => 'FLWSECK-test']);
        $this->assertTrue($this->manager()->isEnabled(PaymentMethod::Card));

        config(['payments.methods.card.enabled' => false]);
        $this->assertFalse($this->manager()->isEnabled(PaymentMethod::Card), 'switched off');
    }

    public function test_the_fake_gateway_is_never_offered_in_production(): void
    {
        config(['payments.methods.card.enabled' => true, 'payments.methods.card.gateway' => 'fake']);
        $this->assertTrue($this->manager()->isEnabled(PaymentMethod::Card));

        $this->app['env'] = 'production';

        $this->assertFalse($this->manager()->isEnabled(PaymentMethod::Card));
    }

    public function test_an_unknown_gateway_disables_the_method_instead_of_failing(): void
    {
        config(['payments.methods.card.enabled' => true, 'payments.methods.card.gateway' => 'nonsense']);

        $this->assertFalse($this->manager()->isEnabled(PaymentMethod::Card));
    }

    public function test_resolves_gateways_by_key_and_by_method(): void
    {
        config(['payments.methods.card.gateway' => 'flutterwave']);

        $this->assertInstanceOf(FakeGateway::class, $this->manager()->gateway('fake'));
        $this->assertInstanceOf(CashOnDeliveryGateway::class, $this->manager()->gatewayFor(PaymentMethod::CashOnDelivery));
        $this->assertInstanceOf(FlutterwaveGateway::class, $this->manager()->gatewayFor(PaymentMethod::Card));
    }

    public function test_rejects_a_gateway_key_that_does_not_exist(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->manager()->gateway('nonsense');
    }

    public function test_unpaid_orders_lapse_after_the_configured_time_for_each_method(): void
    {
        $this->freezeTime();
        config(['shop.unpaid_order_expiry_minutes' => 30, 'payments.manual_expiry_hours' => 24]);

        $this->assertNull($this->manager()->expiryFor(PaymentMethod::CashOnDelivery));
        $this->assertTrue($this->manager()->expiryFor(PaymentMethod::MobileMoney)->equalTo(now()->addMinutes(30)));
        $this->assertTrue($this->manager()->expiryFor(PaymentMethod::Card)->equalTo(now()->addMinutes(30)));
        $this->assertTrue($this->manager()->expiryFor(PaymentMethod::ManualMobileMoney)->equalTo(now()->addHours(24)));
    }
}
