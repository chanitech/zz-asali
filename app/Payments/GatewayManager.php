<?php

namespace App\Payments;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Knows which payment methods are switched on and which gateway serves each.
 */
class GatewayManager
{
    public function __construct(private readonly Container $container) {}

    public function gateway(string $key): PaymentGateway
    {
        $class = config("payments.gateways.{$key}")
            ?? throw new InvalidArgumentException("Unknown payment gateway [{$key}].");

        return $this->container->make($class);
    }

    public function gatewayFor(PaymentMethod $method): PaymentGateway
    {
        return $this->gateway((string) config("payments.methods.{$method->value}.gateway"));
    }

    /** A method is offered when it is switched on and its gateway can run here. */
    public function isEnabled(PaymentMethod $method): bool
    {
        if (! config("payments.methods.{$method->value}.enabled")) {
            return false;
        }

        try {
            return $this->gatewayFor($method)->isAvailable();
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * @return array<int, PaymentMethod>
     */
    public function enabledMethods(): array
    {
        return array_values(array_filter(PaymentMethod::cases(), $this->isEnabled(...)));
    }

    /** When an unpaid order should give its stock back, or null when it never lapses. */
    public function expiryFor(PaymentMethod $method): ?Carbon
    {
        return match ($method) {
            PaymentMethod::CashOnDelivery => null,
            PaymentMethod::ManualMobileMoney => now()->addHours((int) config('payments.manual_expiry_hours')),
            default => now()->addMinutes((int) config('shop.unpaid_order_expiry_minutes')),
        };
    }
}
