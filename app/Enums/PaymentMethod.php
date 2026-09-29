<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case CashOnDelivery = 'cod';
    case MobileMoney = 'mobile_money';
    case ManualMobileMoney = 'manual_mobile_money';
    case Card = 'card';

    public function getLabel(): string
    {
        return match ($this) {
            self::CashOnDelivery => __('Cash on delivery'),
            self::MobileMoney => __('Mobile money'),
            self::ManualMobileMoney => __('Mobile money transfer'),
            self::Card => __('Card'),
        };
    }

    /** One line shown under the method at checkout. */
    public function description(): string
    {
        return match ($this) {
            self::CashOnDelivery => __('Pay in cash when your order arrives.'),
            self::MobileMoney => __('Pay with M-Pesa, Tigo Pesa or Airtel Money on a secure payment page.'),
            self::ManualMobileMoney => __('Send money to our till number. We confirm your order once we see the payment.'),
            self::Card => __('Pay by Visa or Mastercard on a secure payment page.'),
        };
    }

    /** Paid through a provider's hosted page, so the shopper is sent away and comes back. */
    public function isOnline(): bool
    {
        return in_array($this, [self::MobileMoney, self::Card], true);
    }

    /** Whether the customer pays before we ship. */
    public function isPrepaid(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
