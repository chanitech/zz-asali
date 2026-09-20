<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum StockReason: string implements HasLabel
{
    case Restock = 'restock';
    case Adjustment = 'adjustment';
    case OrderPlaced = 'order_placed';
    case OrderCancelled = 'order_cancelled';
    case OrderExpired = 'order_expired';
    case OrderRefunded = 'order_refunded';

    public function getLabel(): string
    {
        return str($this->value)->replace('_', ' ')->ucfirst()->toString();
    }
}
