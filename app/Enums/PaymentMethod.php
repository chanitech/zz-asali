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
            self::CashOnDelivery => 'Cash on delivery',
            self::MobileMoney => 'Mobile money',
            self::ManualMobileMoney => 'Mobile money (manual confirmation)',
            self::Card => 'Card',
        };
    }

    /** Whether the customer pays before we ship. */
    public function isPrepaid(): bool
    {
        return $this !== self::CashOnDelivery;
    }
}
