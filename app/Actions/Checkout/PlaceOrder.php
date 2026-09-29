<?php

namespace App\Actions\Checkout;

use App\Enums\CartIssue;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StockReason;
use App\Exceptions\CartException;
use App\Exceptions\CheckoutException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\ShippingMethod;
use App\Models\StockMovement;
use App\Models\User;
use App\Notifications\NewOrderAlert;
use App\Notifications\OrderPlaced;
use App\Payments\GatewayManager;
use App\Services\Cart\Availability;
use App\Services\Checkout\CouponService;
use App\Services\Checkout\ShippingCalculator;
use App\Services\Pricing\OrderTotals;
use App\Services\Pricing\PriceCalculator;
use App\Support\Locale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Turns a cart into an order. Everything happens in one transaction and nothing the browser
 * showed is trusted: stock, prices, coupon and delivery are all checked again under row locks,
 * so two shoppers can never buy the last jar.
 */
class PlaceOrder
{
    public function __construct(
        private readonly PriceCalculator $prices,
        private readonly Availability $availability,
        private readonly CouponService $coupons,
        private readonly ShippingCalculator $shipping,
        private readonly GatewayManager $gateways,
    ) {}

    /**
     * @throws CheckoutException with a message for the shopper when the order cannot be placed
     */
    public function handle(Cart $cart, CheckoutDetails $details, ?User $user = null): Order
    {
        $order = DB::transaction(function () use ($cart, $details, $user) {
            // Locking the cart makes a double submit wait, then find the cart already consumed.
            $cart = Cart::query()->whereKey($cart->id)->lockForUpdate()->first()
                ?? throw new CheckoutException(__('Your cart is empty.'));

            $items = $cart->items()->get();

            if ($items->isEmpty()) {
                throw new CheckoutException(__('Your cart is empty.'));
            }

            $variants = $this->lockVariants($items);
            $lines = $this->pricedLines($items, $variants, $user);
            $subtotal = $lines->sum('total');

            [$coupon, $discount] = $this->coupon($cart, $subtotal, $user, $details);
            $method = $this->shippingMethod($details);
            $totals = $this->prices->totals($subtotal, $discount, $method->costFor($subtotal - $discount));

            $this->assertPaymentMethod($details->paymentMethod);

            $order = $this->createOrder($details, $user, $totals, $coupon, $method);
            $this->recordLines($order, $lines);
            $this->recordPayment($order);
            $order->statusHistory()->create(['from_status' => null, 'to_status' => OrderStatus::Pending, 'note' => 'Order placed', 'user_id' => $user?->id]);

            $coupon?->increment('used_count');

            if ($user !== null && $details->saveAddress) {
                $this->rememberAddress($user, $details);
            }

            $cart->delete();

            return $order->load('items');
        });

        $order->notify(new OrderPlaced($order));
        Notification::route('mail', Setting::shopEmail())->notify(new NewOrderAlert($order));

        return $order;
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @return Collection<int, ProductVariant>
     */
    private function lockVariants(Collection $items): Collection
    {
        return ProductVariant::query()
            ->withTrashed()
            ->whereIn('id', $items->pluck('product_variant_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->with([
                'wholesalePrices',
                'product' => fn ($products) => $products->withTrashed()->with('category'),
            ])
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int, CartItem>  $items
     * @param  Collection<int, ProductVariant>  $variants
     * @return Collection<int, array{variant: ProductVariant, quantity: int, unit_price: int, total: int}>
     */
    private function pricedLines(Collection $items, Collection $variants, ?User $user): Collection
    {
        return $items->map(function (CartItem $item) use ($variants, $user) {
            $variant = $variants->get($item->product_variant_id)
                ?? throw new CheckoutException(__('An item in your cart is no longer available.'));

            if ($issue = $this->availability->issueFor($variant, $item->quantity, $user)) {
                throw new CheckoutException($this->explain($issue, $variant));
            }

            $unitPrice = $this->prices->unitPrice($variant, $item->quantity, $user);

            return [
                'variant' => $variant,
                'quantity' => $item->quantity,
                'unit_price' => $unitPrice,
                'total' => $unitPrice * $item->quantity,
            ];
        });
    }

    private function explain(CartIssue $issue, ProductVariant $variant): string
    {
        $name = "{$variant->product->tr('name')} ({$variant->tr('label')})";

        return match ($issue) {
            CartIssue::SoldOut => __('Sorry, :name just sold out. Please update your cart.', ['name' => $name]),
            CartIssue::LowStock => __('Sorry, only :count of :name are left. Please update your cart.', ['count' => $variant->stock, 'name' => $name]),
            CartIssue::WholesaleOnly => __(':name is for approved wholesale accounts only.', ['name' => $name]),
            CartIssue::Unavailable => __(':name is no longer available. Please update your cart.', ['name' => $name]),
        };
    }

    /**
     * @return array{0: ?Coupon, 1: int}
     */
    private function coupon(Cart $cart, int $subtotal, ?User $user, CheckoutDetails $details): array
    {
        if ($cart->coupon_id === null) {
            return [null, 0];
        }

        $coupon = Coupon::query()->lockForUpdate()->find($cart->coupon_id);

        if ($coupon === null) {
            return [null, 0];
        }

        try {
            $this->coupons->assertUsable($coupon, $subtotal, $user, $details->email);
        } catch (CartException $e) {
            throw new CheckoutException(__('Your discount code could not be applied.').' '.$e->getMessage());
        }

        return [$coupon, $this->coupons->discountFor($coupon, $subtotal)];
    }

    private function shippingMethod(CheckoutDetails $details): ShippingMethod
    {
        $method = ShippingMethod::query()->active()->with('zone')->find($details->shippingMethodId);

        $servesRegion = $method !== null
            && $method->zone->is_active
            && $this->shipping->zoneFor($details->region)?->is($method->zone);

        return $servesRegion
            ? $method
            : throw new CheckoutException(__("That delivery option isn't available for :region. Please choose another.", ['region' => $details->region]));
    }

    private function assertPaymentMethod(PaymentMethod $method): void
    {
        if (! $this->gateways->isEnabled($method)) {
            throw new CheckoutException(__('That payment method is not available.'));
        }
    }

    private function createOrder(CheckoutDetails $details, ?User $user, OrderTotals $totals, ?Coupon $coupon, ShippingMethod $method): Order
    {
        return Order::query()->create([
            'user_id' => $user?->id,
            'customer_name' => $details->name,
            'customer_email' => mb_strtolower($details->email),
            'customer_phone' => $details->phone,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => $details->paymentMethod,
            'currency' => config('shop.currency'),
            'subtotal' => $totals->subtotal,
            'discount_total' => $totals->discount,
            'shipping_total' => $totals->shipping,
            'tax_total' => $totals->tax,
            'total' => $totals->total(),
            'coupon_id' => $coupon?->id,
            'coupon_code' => $coupon?->code,
            'shipping_method_id' => $method->id,
            'shipping_method_name' => $method->name,
            'shipping_address' => $details->shippingAddress(),
            'notes' => $details->notes,
            'is_wholesale' => (bool) $user?->isWholesale(),
            'locale' => Locale::forCustomer(),
            'placed_at' => now(),
            'expires_at' => $this->gateways->expiryFor($details->paymentMethod),
        ]);
    }

    /**
     * Snapshots each line and takes it off the shelf, leaving a stock movement as the audit trail.
     *
     * @param  Collection<int, array{variant: ProductVariant, quantity: int, unit_price: int, total: int}>  $lines
     */
    private function recordLines(Order $order, Collection $lines): void
    {
        foreach ($lines as $line) {
            /** @var ProductVariant $variant */
            $variant = $line['variant'];

            $order->items()->create([
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'variant_label' => $variant->label,
                'sku' => $variant->sku,
                'unit_price' => $line['unit_price'],
                'quantity' => $line['quantity'],
                'line_total' => $line['total'],
            ]);

            $variant->decrement('stock', $line['quantity']);

            StockMovement::query()->create([
                'product_variant_id' => $variant->id,
                'quantity_change' => -$line['quantity'],
                'stock_after' => $variant->stock,
                'reason' => StockReason::OrderPlaced,
                'reference_type' => $order->getMorphClass(),
                'reference_id' => $order->id,
            ]);
        }
    }

    private function recordPayment(Order $order): void
    {
        Payment::query()->create([
            'order_id' => $order->id,
            'gateway' => $this->gateways->gatewayFor($order->payment_method)->key(),
            'method' => $order->payment_method,
            'reference' => $order->number.'-1',
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'currency' => $order->currency,
        ]);
    }

    private function rememberAddress(User $user, CheckoutDetails $details): void
    {
        $address = $details->shippingAddress();

        $exists = $user->addresses()
            ->where('line1', $address['line1'])
            ->where('city', $address['city'])
            ->where('region', $address['region'])
            ->exists();

        if (! $exists) {
            $user->addresses()->create($address + [
                'label' => $address['city'],
                'is_default' => $user->addresses()->doesntExist(),
            ]);
        }
    }
}
