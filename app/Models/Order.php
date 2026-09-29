<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\Locale;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Guarded([])]
#[RouteKey('number')]
class Order extends Model implements HasLocalePreference
{
    use HasFactory, Notifiable;

    /** Mirrors the column defaults so a freshly created model matches what the database holds. */
    protected $attributes = [
        'status' => 'pending',
        'payment_status' => 'unpaid',
        'is_wholesale' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'subtotal' => 'integer',
            'discount_total' => 'integer',
            'shipping_total' => 'integer',
            'tax_total' => 'integer',
            'total' => 'integer',
            'shipping_address' => 'array',
            'billing_address' => 'array',
            'is_wholesale' => 'boolean',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            $order->public_token ??= Str::random(48);
            $order->currency ??= config('shop.currency');
            // Placeholder so the NOT NULL unique column accepts the insert.
            $order->number ??= 'TMP-'.Str::random(20);
        });

        // The final number embeds the row id, so it is set right after insert.
        static::created(function (self $order) {
            if (str_starts_with($order->number, 'TMP-')) {
                $order->forceFill(['number' => static::makeNumber($order)])->saveQuietly();
            }
        });
    }

    /** e.g. GH-2026-000042 */
    public static function makeNumber(self $order): string
    {
        return sprintf(
            '%s-%s-%06d',
            config('shop.order_number_prefix'),
            ($order->placed_at ?? $order->created_at ?? now())->format('Y'),
            $order->getKey(),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest('id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function shippingMethod(): BelongsTo
    {
        return $this->belongsTo(ShippingMethod::class);
    }

    /** Orders are notified at the address and number the customer gave, guest or not. */
    public function routeNotificationForMail(): string
    {
        return $this->customer_email;
    }

    public function routeNotificationForSms(): ?string
    {
        return $this->customer_phone;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Paid;
    }

    /** Emails and texts go out in the language the customer uses on the storefront. */
    public function preferredLocale(): ?string
    {
        return Locale::isSupported($this->locale) ? $this->locale : null;
    }
}
