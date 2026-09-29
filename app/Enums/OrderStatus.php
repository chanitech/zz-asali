<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function getLabel(): string
    {
        return __(ucfirst($this->value));
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Paid => 'info',
            self::Processing => 'warning',
            self::Shipped => 'primary',
            self::Delivered, self::Completed => 'success',
            self::Cancelled, self::Refunded => 'danger',
        };
    }

    /**
     * Statuses this one may move to. COD orders skip "paid" and go straight
     * from pending to processing.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Paid, self::Processing, self::Cancelled],
            self::Paid => [self::Processing, self::Cancelled, self::Refunded],
            self::Processing => [self::Shipped, self::Cancelled, self::Refunded],
            self::Shipped => [self::Delivered, self::Refunded],
            self::Delivered => [self::Completed, self::Refunded],
            self::Completed => [self::Refunded],
            self::Cancelled, self::Refunded => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    /** Whether reaching this status puts the reserved stock back on the shelf. */
    public function releasesStock(): bool
    {
        return in_array($this, [self::Cancelled, self::Refunded], true);
    }

    /** Statuses in which the order still counts as revenue. */
    public static function revenue(): array
    {
        return [self::Paid, self::Processing, self::Shipped, self::Delivered, self::Completed];
    }
}
