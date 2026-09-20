<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WholesaleStatus: string implements HasColor, HasLabel
{
    case None = 'none';
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function getLabel(): string
    {
        return $this === self::None ? 'Retail customer' : ucfirst($this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::None => 'gray',
            self::Pending => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }
}
