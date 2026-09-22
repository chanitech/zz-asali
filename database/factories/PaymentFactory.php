<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'gateway' => 'fake',
            'method' => PaymentMethod::MobileMoney,
            'reference' => strtoupper(fake()->unique()->bothify('GH-####-??')).'-1',
            'status' => PaymentStatus::Pending,
            'amount' => 50000,
            'currency' => 'TZS',
        ];
    }

    /** A payment that matches the order's own total and currency. */
    public function forOrder(Order $order, string $gateway = 'fake'): static
    {
        return $this->state(fn () => [
            'order_id' => $order->id,
            'gateway' => $gateway,
            'method' => $order->payment_method,
            'reference' => $order->number.'-'.($order->payments()->count() + 1),
            'amount' => $order->total,
            'currency' => $order->currency,
        ]);
    }

    public function paid(): static
    {
        return $this->state(['status' => PaymentStatus::Paid, 'paid_at' => now()]);
    }

    public function failed(): static
    {
        return $this->state(['status' => PaymentStatus::Failed]);
    }
}
