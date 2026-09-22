<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '2557'.fake()->numerify('########'),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'currency' => config('shop.currency'),
            'subtotal' => 0,
            'discount_total' => 0,
            'shipping_total' => 0,
            'tax_total' => 0,
            'total' => 0,
            'shipping_address' => [
                'recipient_name' => fake()->name(),
                'phone' => '2557'.fake()->numerify('########'),
                'line1' => fake()->streetAddress(),
                'city' => 'Dar es Salaam',
                'region' => 'Dar es Salaam',
                'country' => 'TZ',
            ],
            'placed_at' => now(),
        ];
    }

    /**
     * Adds line items (snapshotting the variants' current names and prices)
     * and recalculates the order totals.
     */
    public function withItems(int $count = 2, int $quantity = 1): static
    {
        return $this->afterCreating(function (Order $order) use ($count, $quantity) {
            $variants = ProductVariant::query()->with('product')->inRandomOrder()->limit($count)->get();

            if ($variants->isEmpty()) {
                $variants = ProductVariant::factory()->count($count)->create()->load('product');
            }

            foreach ($variants as $variant) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name' => $variant->product->name,
                    'variant_label' => $variant->label,
                    'sku' => $variant->sku,
                    'unit_price' => $variant->price,
                    'quantity' => $quantity,
                    'line_total' => $variant->price * $quantity,
                ]);
            }

            $subtotal = (int) $order->items()->sum('line_total');
            $order->update([
                'subtotal' => $subtotal,
                'total' => $subtotal + $order->shipping_total + $order->tax_total - $order->discount_total,
            ]);
        });
    }

    /** An online order waiting to be paid, holding its stock until it expires. */
    public function awaitingPayment(PaymentMethod $method = PaymentMethod::MobileMoney): static
    {
        return $this->state([
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => $method,
            'expires_at' => now()->addMinutes(30),
        ]);
    }

    /** Adds one pending payment attempt for the order's current total. Call after items are added. */
    public function withPayment(string $gateway = 'fake'): static
    {
        return $this->afterCreating(fn (Order $order) => Payment::factory()->forOrder($order->refresh(), $gateway)->create());
    }

    public function expired(): static
    {
        return $this->state(['expires_at' => now()->subMinute()]);
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function paid(): static
    {
        return $this->state([
            'status' => OrderStatus::Paid,
            'payment_status' => PaymentStatus::Paid,
            'payment_method' => PaymentMethod::MobileMoney,
            'paid_at' => now(),
        ]);
    }

    public function guest(): static
    {
        return $this->state(['user_id' => null]);
    }
}
