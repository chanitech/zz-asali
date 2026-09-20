<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReviewStatus;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Demo orders, payments and verified-purchase reviews. This writes rows
 * directly; the real checkout flow (with stock reservation) arrives in Phase 3.
 */
class DemoOrderSeeder extends Seeder
{
    /** Weighted so the dashboard has a believable mix. */
    private const STATUS_WEIGHTS = [
        'completed' => 45, 'delivered' => 10, 'shipped' => 8, 'processing' => 10,
        'paid' => 5, 'pending' => 8, 'cancelled' => 9, 'refunded' => 5,
    ];

    public function run(): void
    {
        if (Order::query()->exists()) {
            return;
        }

        $customers = User::role(User::ROLE_CUSTOMER)->get();
        $variants = ProductVariant::query()->with('product')
            ->whereHas('product', fn ($q) => $q->active()->where('is_wholesale_only', false))
            ->get();
        $methods = ShippingMethod::query()->where('is_active', true)->get();
        $coupons = Coupon::query()->get();

        for ($i = 0; $i < 48; $i++) {
            $this->createOrder($customers, $variants, $methods, $coupons);
        }

        $this->createReviews();
        $this->refreshUnitsSold();
    }

    private function createOrder($customers, $variants, $methods, $coupons): void
    {
        $status = OrderStatus::from($this->weightedStatus());
        $guest = random_int(1, 100) <= 20;
        $user = $guest ? null : $customers->random();
        $placedAt = Carbon::now()->subDays(random_int(1, 90))->subMinutes(random_int(0, 1400));

        $method = $methods->random();
        $paymentMethod = $method->name === 'Pick up at our shop' && random_int(0, 1)
            ? PaymentMethod::CashOnDelivery
            : Arr::random([PaymentMethod::MobileMoney, PaymentMethod::MobileMoney, PaymentMethod::MobileMoney, PaymentMethod::Card, PaymentMethod::CashOnDelivery]);

        $lines = $variants->random(random_int(1, 4))->map(fn (ProductVariant $v) => [
            'variant' => $v, 'quantity' => random_int(1, 3),
        ]);
        $subtotal = $lines->sum(fn ($l) => $l['variant']->price * $l['quantity']);

        $coupon = random_int(1, 100) <= 15 ? $coupons->random() : null;
        $discount = $coupon && $subtotal >= $coupon->min_subtotal
            ? $this->couponDiscount($coupon, $subtotal)
            : 0;
        $coupon = $discount > 0 ? $coupon : null;

        $shipping = $method->costFor($subtotal - $discount);

        $address = $user?->addresses()->first()?->toSnapshot() ?? [
            'recipient_name' => $user?->name ?? fake()->name(),
            'phone' => '2557'.fake()->numerify('########'),
            'line1' => fake()->streetAddress(),
            'city' => 'Dar es Salaam',
            'region' => 'Dar es Salaam',
            'country' => 'TZ',
        ];

        $paid = in_array($status, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed, OrderStatus::Refunded], true);
        // Cash on delivery is only collected once the parcel is handed over.
        $collected = in_array($status, [OrderStatus::Delivered, OrderStatus::Completed], true);
        $isPaid = $paymentMethod === PaymentMethod::CashOnDelivery ? $collected : $paid;
        // COD orders skip the "paid" step and go straight to processing.
        if ($paymentMethod === PaymentMethod::CashOnDelivery && $status === OrderStatus::Paid) {
            $status = OrderStatus::Processing;
        }

        $order = Order::create([
            'user_id' => $user?->id,
            'customer_name' => $address['recipient_name'],
            'customer_email' => $user?->email ?? fake()->safeEmail(),
            'customer_phone' => $address['phone'],
            'status' => $status,
            'payment_status' => $isPaid
                ? ($status === OrderStatus::Refunded ? PaymentStatus::Refunded : PaymentStatus::Paid)
                : ($status === OrderStatus::Cancelled && $paymentMethod->isPrepaid() ? PaymentStatus::Failed : PaymentStatus::Unpaid),
            'payment_method' => $paymentMethod,
            'currency' => config('shop.currency'),
            'subtotal' => $subtotal,
            'discount_total' => $discount,
            'shipping_total' => $shipping,
            'tax_total' => 0,
            'total' => $subtotal - $discount + $shipping,
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
            'shipping_address' => $address,
            'placed_at' => $placedAt,
            'paid_at' => $isPaid ? $placedAt->copy()->addMinutes(random_int(2, 30)) : null,
            'shipped_at' => in_array($status, [OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed], true) ? $placedAt->copy()->addDay() : null,
            'delivered_at' => in_array($status, [OrderStatus::Delivered, OrderStatus::Completed], true) ? $placedAt->copy()->addDays(random_int(2, 4)) : null,
            'cancelled_at' => $status === OrderStatus::Cancelled ? $placedAt->copy()->addHours(random_int(1, 20)) : null,
            'created_at' => $placedAt,
            'updated_at' => $placedAt,
        ]);

        foreach ($lines as $line) {
            /** @var ProductVariant $v */
            $v = $line['variant'];
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $v->product_id,
                'product_variant_id' => $v->id,
                'product_name' => $v->product->name,
                'variant_label' => $v->label,
                'sku' => $v->sku,
                'unit_price' => $v->price,
                'quantity' => $line['quantity'],
                'line_total' => $v->price * $line['quantity'],
            ]);
        }

        if ($paymentMethod !== PaymentMethod::CashOnDelivery || $isPaid) {
            Payment::create([
                'order_id' => $order->id,
                'gateway' => $paymentMethod === PaymentMethod::CashOnDelivery ? 'cod' : 'fake',
                'method' => $paymentMethod,
                'reference' => $order->number.'-1',
                'status' => $isPaid ? ($status === OrderStatus::Refunded ? PaymentStatus::Refunded : PaymentStatus::Paid) : ($status === OrderStatus::Cancelled ? PaymentStatus::Failed : PaymentStatus::Pending),
                'amount' => $order->total,
                'currency' => $order->currency,
                'paid_at' => $order->paid_at,
                'created_at' => $placedAt,
                'updated_at' => $placedAt,
            ]);
        }

        $this->writeHistory($order, $paymentMethod, $placedAt);
    }

    /** Records the path the order took to reach its current status. */
    private function writeHistory(Order $order, PaymentMethod $method, Carbon $placedAt): void
    {
        $path = match ($order->status) {
            OrderStatus::Pending => [OrderStatus::Pending],
            OrderStatus::Paid => [OrderStatus::Pending, OrderStatus::Paid],
            OrderStatus::Processing => [OrderStatus::Pending, ...($method->isPrepaid() ? [OrderStatus::Paid] : []), OrderStatus::Processing],
            OrderStatus::Shipped => [OrderStatus::Pending, ...($method->isPrepaid() ? [OrderStatus::Paid] : []), OrderStatus::Processing, OrderStatus::Shipped],
            OrderStatus::Delivered => [OrderStatus::Pending, ...($method->isPrepaid() ? [OrderStatus::Paid] : []), OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered],
            OrderStatus::Completed => [OrderStatus::Pending, ...($method->isPrepaid() ? [OrderStatus::Paid] : []), OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered, OrderStatus::Completed],
            OrderStatus::Cancelled => [OrderStatus::Pending, OrderStatus::Cancelled],
            OrderStatus::Refunded => [OrderStatus::Pending, ...($method->isPrepaid() ? [OrderStatus::Paid] : []), OrderStatus::Processing, OrderStatus::Refunded],
        };

        $previous = null;
        foreach ($path as $step => $to) {
            $order->statusHistory()->create([
                'from_status' => $previous,
                'to_status' => $to,
                'created_at' => $placedAt->copy()->addHours($step * 6),
                'updated_at' => $placedAt->copy()->addHours($step * 6),
            ]);
            $previous = $to;
        }
    }

    private function couponDiscount(Coupon $coupon, int $subtotal): int
    {
        $amount = $coupon->type->value === 'percent'
            ? (int) floor($subtotal * $coupon->value / 100)
            : $coupon->value;

        if ($coupon->max_discount !== null) {
            $amount = min($amount, $coupon->max_discount);
        }

        return min($amount, $subtotal);
    }

    private function weightedStatus(): string
    {
        $roll = random_int(1, array_sum(self::STATUS_WEIGHTS));

        foreach (self::STATUS_WEIGHTS as $status => $weight) {
            if (($roll -= $weight) <= 0) {
                return $status;
            }
        }

        return 'completed';
    }

    /** Verified reviews from customers whose orders were delivered. */
    private function createReviews(): void
    {
        $bodies = [
            5 => ['Absolutely delicious', 'Tastes like real honey should. Rich, aromatic and gone far too quickly. Ordering again.'],
            4 => ['Really good', 'Great flavour and well packed. Delivery was quick too. Would like a bigger size next time.'],
            3 => ['Good, not amazing', 'Nice honey, though it crystallised faster than I expected. Fine once warmed.'],
            2 => ['Not for me', 'Flavour was stronger than I like. The quality seems fine, just not to my taste.'],
        ];

        $orders = Order::query()->with('items')->whereNotNull('user_id')
            ->whereIn('status', [OrderStatus::Delivered, OrderStatus::Completed])->get();

        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                if (random_int(1, 100) > 55 || $item->product_id === null) {
                    continue;
                }

                if (Review::query()->where('product_id', $item->product_id)->where('user_id', $order->user_id)->exists()) {
                    continue;
                }

                $rating = Arr::random([5, 5, 5, 5, 4, 4, 4, 3, 2]);
                [$title, $body] = $bodies[$rating];

                Review::factory()->create([
                    'product_id' => $item->product_id,
                    'user_id' => $order->user_id,
                    'order_id' => $order->id,
                    'rating' => $rating,
                    'title' => $title,
                    'body' => $body,
                    'status' => random_int(1, 100) <= 85 ? ReviewStatus::Approved : ReviewStatus::Pending,
                    'is_verified_purchase' => true,
                    'created_at' => $order->delivered_at?->addDays(random_int(1, 5)) ?? now(),
                ]);
            }
        }
    }

    /** Bestseller ranking is driven by real quantities on paid orders. */
    private function refreshUnitsSold(): void
    {
        $sold = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', array_map(fn ($s) => $s->value, OrderStatus::revenue()))
            ->groupBy('order_items.product_id')
            ->selectRaw('order_items.product_id, SUM(order_items.quantity) as qty')
            ->pluck('qty', 'product_id');

        foreach ($sold as $productId => $qty) {
            // Keep the catalogue's seeded popularity and add the real orders on top.
            Product::query()->whereKey($productId)->increment('units_sold', (int) $qty);
        }
    }
}
