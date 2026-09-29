<?php

namespace App\Services\Checkout;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Exceptions\CartException;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

class CouponService
{
    public function find(string $code): ?Coupon
    {
        return Coupon::query()->where('code', strtoupper(trim($code)))->first();
    }

    /**
     * @throws CartException with the reason, worded for the shopper
     */
    public function assertUsable(Coupon $coupon, int $subtotal, ?User $user = null, ?string $email = null): void
    {
        if (! $coupon->is_active) {
            throw new CartException(__("That code isn't valid."));
        }

        if ($coupon->starts_at?->isFuture()) {
            throw new CartException(__("That code isn't active yet."));
        }

        if ($coupon->expires_at?->isPast()) {
            throw new CartException(__('That code has expired.'));
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new CartException(__('That code has been fully redeemed.'));
        }

        if ($subtotal < $coupon->min_subtotal) {
            throw new CartException(__('Spend at least :amount to use that code.', ['amount' => Money::format($coupon->min_subtotal)]));
        }

        if ($coupon->per_user_limit !== null && $this->timesUsedBy($coupon, $user, $email) >= $coupon->per_user_limit) {
            throw new CartException(__("You've already used that code."));
        }
    }

    /**
     * Amount taken off, never more than the subtotal.
     */
    public function discountFor(Coupon $coupon, int $subtotal): int
    {
        $discount = $coupon->type === CouponType::Percent
            ? intdiv($subtotal * $coupon->value, 100)
            : $coupon->value;

        if ($coupon->max_discount !== null) {
            $discount = min($discount, $coupon->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    /**
     * Orders that still hold the coupon, matched by account or by the email used at checkout.
     */
    private function timesUsedBy(Coupon $coupon, ?User $user, ?string $email): int
    {
        if ($user === null && blank($email)) {
            return 0;
        }

        return Order::query()
            ->where('coupon_id', $coupon->id)
            ->where('status', '!=', OrderStatus::Cancelled)
            ->where(function (Builder $orders) use ($user, $email) {
                $orders->when($user, fn (Builder $q) => $q->orWhere('user_id', $user->id))
                    ->when(filled($email), fn (Builder $q) => $q->orWhereRaw('LOWER(customer_email) = ?', [mb_strtolower((string) $email)]));
            })
            ->count();
    }
}
